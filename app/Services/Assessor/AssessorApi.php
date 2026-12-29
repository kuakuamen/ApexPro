<?php

namespace App\Services\Assessor;

use App\Models\AssistantDraft;
use App\Models\User;
use App\Support\WorkoutText;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * A porta do assessor do painel para o sistema: roda as MESMAS rotas /api/assistant/* do assessor do WhatsApp,
 * dentro do próprio Laravel (sem HTTP, sem token e sem número de celular). Quem fala é o personal logado.
 *
 * Igual ao WhatsApp (plugin-apex/core.mjs e confirm.mjs): consulta roda direto; o que grava, altera ou exclui
 * fica esperando o personal confirmar (botão "Confirmar" ou um "sim" digitado/falado).
 */
class AssessorApi
{
    public const METHODS = ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'];
    private const MAX_FILES = 8;
    private const MAX_PENDING = 20;

    /** Não mexem em dado de aluno: prévia, rascunho da IA (que ainda depende de aprovação) e comparação. */
    private const FREE = [
        '#^students/\d+/measurements/preview$#',
        '#^students/\d+/(ai-assessment|workouts/ai|diets/ai)$#',
        '#^drafts/\d+/(refine|discard)$#',
        '#^students/\d+/evolution/photo-compare$#',
        '#^workouts/\d+/edit-preview$#',
        '#^students/\d+/workouts/preview$#',
        '#^measurements/\d+/edit-preview$#',
        '#^(services|services/\d+|students/\d+/services|settings/workout-summary)/preview$#',
    ];

    /** Antes de pedir o "sim", o próprio sistema diz o que muda: [ação, rota, método da prévia, final da rota da prévia]. */
    private const PREVIEWS = [
        ['PATCH', '#^measurements/\d+$#', 'POST', '/edit-preview'],
        ['POST', '#^services$#', 'POST', '/preview'],
        ['PUT', '#^services/\d+$#', 'POST', '/preview'],
        ['POST', '#^students/\d+/services$#', 'POST', '/preview'],
        ['DELETE', '#^students/\d+/services/\d+$#', 'GET', '/preview'],
        ['DELETE', '#^diets/\d+$#', 'GET', '/delete-preview'],
        ['PATCH', '#^settings/workout-summary$#', 'POST', '/preview'],
        ['PATCH', '#^financial/payments/\d+/reverse$#', 'GET', '-preview'],
    ];

    /** O que será feito, em português, montado aqui (não pela IA) para o personal conferir. */
    private const LABELS = [
        ['POST', '#^students$#', 'Cadastrar aluno'],
        ['PUT', '#^students/\d+$#', 'Alterar o cadastro do aluno'],
        ['PATCH', '#^students/\d+/status$#', 'Ativar ou inativar o aluno'],
        ['POST', '#^students/\d+/reset-password$#', 'Gerar nova senha para o aluno'],
        ['POST', '#^students/\d+/measurements$#', 'Gravar avaliação física'],
        ['POST', '#^measurements/\d+/photos$#', 'Guardar fotos na avaliação'],
        ['PATCH', '#^measurements/\d+$#', 'Corrigir a avaliação física'],
        ['DELETE', '#^measurements/\d+$#', 'EXCLUIR a avaliação física (não dá para desfazer)'],
        ['POST', '#^students/\d+/workouts$#', 'Gravar treino novo'],
        ['PATCH', '#^workouts/\d+$#', 'Alterar o treino que o aluno já tem'],
        ['PATCH', '#^workouts/\d+/active$#', 'Ativar ou inativar o treino'],
        ['DELETE', '#^workouts/\d+$#', 'EXCLUIR o treino (não dá para desfazer)'],
        ['PATCH', '#^diets/\d+$#', 'Alterar a dieta que o aluno já tem'],
        ['DELETE', '#^diets/\d+$#', 'EXCLUIR a dieta (não dá para desfazer)'],
        ['POST', '#^services$#', 'Criar serviço no catálogo'],
        ['PATCH', '#^settings/workout-summary$#', 'Mudar o seu resumo dos treinos no WhatsApp'],
        ['PUT', '#^services/\d+$#', 'Alterar serviço do catálogo'],
        ['POST', '#^students/\d+/services$#', 'Lançar serviço'],
        ['DELETE', '#^students/\d+/services/\d+$#', 'CANCELAR o serviço lançado (não dá para desfazer)'],
        ['POST', '#^students/\d+/library/apply$#', 'Aplicar modelo da biblioteca ao aluno'],
        ['POST', '#^(workouts|diets)/\d+/library$#', 'Salvar como modelo na biblioteca'],
        ['POST', '#^agenda$#', 'Anotar compromisso na agenda'],
        ['POST', '#^agenda/slots/change$#', 'Mudar os horários fixos da semana'],
        ['PATCH', '#^agenda/\d+$#', 'Alterar o compromisso'],
        ['PATCH', '#^agenda/\d+/done$#', 'Concluir o compromisso'],
        ['DELETE', '#^agenda/\d+$#', 'Desmarcar o compromisso'],
        ['POST', '#^financial/plans$#', 'Criar plano'],
        ['PUT', '#^financial/plans/\d+$#', 'Alterar plano'],
        ['POST', '#^financial/student-plans$#', 'Vincular aluno ao plano'],
        ['PATCH', '#^financial/student-plans/\d+/access$#', 'Suspender ou liberar o acesso do aluno'],
        ['POST', '#^financial/payments(/standalone)?$#', 'Lançar pagamento'],
        ['PATCH', '#^financial/payments/\d+/paid$#', 'Dar baixa no pagamento'],
        ['PATCH', '#^financial/payments/\d+/reverse$#', 'ESTORNAR o pagamento'],
        ['POST', '#^financial/generate$#', 'Gerar as cobranças do mês'],
        ['POST', '#^financial/suspend-check$#', 'Verificar inadimplência (pode bloquear alunos)'],
    ];

    public function __construct(private User $personal, private AssessorStore $store)
    {
    }

    public static function allowedRoute(mixed $route): bool
    {
        // system/* são os avisos automáticos e devolvem dados de todos os personals: nunca pela conversa.
        return is_string($route)
            && preg_match('#^[\w-]+(/[\w-]+)*$#', $route)
            && !preg_match('#^system(/|$)#i', $route);
    }

    public static function needsConfirmation(string $method, string $route): bool
    {
        if ($method === 'GET') {
            return false;
        }
        if ($method === 'POST') {
            foreach (self::FREE as $re) {
                if (preg_match($re, $route)) {
                    return false;
                }
            }
        }

        return true;
    }

    public static function label(string $method, string $route): string
    {
        foreach (self::LABELS as [$m, $re, $text]) {
            if ($m === $method && preg_match($re, $route)) {
                return $text;
            }
        }

        return "{$method} {$route}";
    }

    /**
     * Chamada feita pela IA da conversa. Pode mudar $data (pending) por referência.
     * Devolve [resultado para a IA, cartões para a tela].
     */
    public function run(array $params, array &$data): array
    {
        $call = $this->normalize($params, $data);
        if (isset($call['error'])) {
            return [$call, []];
        }

        if ($call['path'] === 'confirmar') {
            return [$this->fail('not_confirmed', 'Quem confirma é o personal: pelo botão Confirmar na tela ou respondendo sim. NADA foi feito agora. Mostre o resumo e pergunte "Confirma?".'), []];
        }

        // Rascunho mudou: a aprovação antiga deixa de valer.
        if (preg_match('#^drafts/(\d+)/(refine|discard)$#', $call['path'], $m)) {
            foreach ($data['pending'] as $id => $p) {
                if ($p['call']['path'] === "drafts/{$m[1]}/approve") {
                    unset($data['pending'][$id]);
                }
            }
        }

        if (!self::needsConfirmation($call['method'], $call['path'])) {
            $result = $this->execute($call, $data);

            return [$this->stamp($result, $call['method']), $this->cardsFor($result)];
        }

        $what = self::label($call['method'], $call['path']);
        if (preg_match('#^drafts/(\d+)/approve$#', $call['path'], $m)) {
            $d = $this->execute(['method' => 'GET', 'path' => "drafts/{$m[1]}", 'json' => [], 'query' => '', 'files' => []], $data);
            if (empty($d['ok'])) {
                return [$d, []];
            }
            if ((new AssistantDraft(['type' => $d['type'] ?? '']))->needsChoice($call['json'])) {
                return [$this->fail('choose_what_to_approve', AssistantDraft::CHOOSE), []];
            }
            // Do mesmo rascunho vale só o último pedido: "só a avaliação" troca "avaliação e treino".
            $data['pending'] = array_filter($data['pending'], fn ($p) => $p['call']['path'] !== $call['path']);
            $json = $call['json'];
            $keep = in_array($json['keep_others'] ?? null, [true, 1, '1'], true);
            $what = ($d['type'] ?? '') === 'ai_diet'
                ? 'Aprovar a dieta gerada pela IA' . (($json['name'] ?? $d['result']['name'] ?? '') ? ' "' . ($json['name'] ?? $d['result']['name']) . '"' : '')
                    . ($keep ? ' (as dietas ativas do aluno continuam ativas)' : ' (ela substitui a dieta ativa do aluno)')
                : (in_array($json['only_assessment'] ?? null, [true, 1, '1'], true)
                    ? 'Salvar só a avaliação postural na ficha do aluno (o treino atual não muda e nenhum treino novo é criado)'
                    : (($d['type'] ?? '') === 'ai_assessment' ? 'Salvar a avaliação postural e aprovar o treino gerado pela IA' : 'Aprovar o treino gerado pela IA') . (($json['workout_name'] ?? $d['result']['name'] ?? '') ? ' "' . ($json['workout_name'] ?? $d['result']['name']) . '"' : '')
                    . ' (ele substitui os treinos ativos do aluno)');
        }

        // Mudança no treino: o sistema confere antes e diz, com nomes, o que muda e o que se perde.
        $preview = [];
        if ($call['method'] === 'PATCH' && preg_match('#^workouts/\d+$#', $call['path'])) {
            $d = $this->execute(['method' => 'POST', 'path' => $call['path'] . '/edit-preview'] + $call, $data);
            if (empty($d['ok'])) {
                return [$d + ['executed' => false], []];
            }
            $preview = array_filter(array_intersect_key($d, array_flip(['changes', 'warnings', 'custom_exercises_without_video'])));
            $what .= " (\"{$d['workout_name']}\", {$d['student']}): " . implode('; ', array_merge($d['changes'], $d['warnings']));
        }

        // Treino novo: o personal vê o treino inteiro, do jeito que vai ficar gravado, antes de confirmar.
        if ($call['method'] === 'POST' && preg_match('#^students/\d+/workouts$#', $call['path'])) {
            $d = $this->execute(['path' => $call['path'] . '/preview'] + $call, $data);
            if (empty($d['ok'])) {
                return [$d + ['executed' => false], []];
            }
            $preview = ['workout' => array_filter(array_intersect_key($d, array_flip(['days', 'notes', 'warnings', 'custom_exercises_without_video'])))];
            $what .= " \"{$d['workout_name']}\" para {$d['student']}";
            $details = WorkoutText::full($d);
        }

        foreach (self::PREVIEWS as [$m, $re, $previewMethod, $suffix]) {
            if ($call['method'] === $m && preg_match($re, $call['path'])) {
                $d = $this->execute(['method' => $previewMethod, 'path' => $call['path'] . $suffix] + $call, $data);
                if (empty($d['ok'])) {
                    return [$d + ['executed' => false], []];
                }
                $preview = array_filter(array_intersect_key($d, array_flip(['changes', 'warnings'])));
                $what .= ": {$d['title']}";
                $lines = implode("\n", array_map(fn ($l) => "- {$l}", array_merge($d['changes'], $d['warnings'])));
            }
        }

        if (count($data['pending']) >= self::MAX_PENDING) {
            return [$this->fail('too_many_pending', 'Há ações demais esperando confirmação. Peça para o personal confirmar ou cancelar as que já estão na tela.'), []];
        }

        $id = Str::lower(Str::random(12));
        $data['pending'][$id] = [
            'id' => $id,
            'label' => $what,
            'call' => $call,
            'at' => now()->timestamp,
        ];

        return [[
            'ok' => false,
            'error' => 'needs_confirmation',
            'executed' => false,
            'summary' => array_filter([
                'action' => $what,
                'path' => $call['path'],
                'data' => isset($preview['workout']) || isset($lines) ? null : ($call['json'] ?: null),
                'photos' => count($call['files']) ?: null,
            ] + $preview),
            'message' => 'NADA foi gravado ainda. ' . (isset($details)
                    ? 'O treino inteiro já aparece no cartão da tela: não repita a lista. Diga em uma ou duas linhas o que ficou sem informação no pedido ou no PDF'
                    : 'Mostre ao personal, em poucas linhas, exatamente o que está em summary (nomes em vez de números)')
                . ' e pergunte "Confirma?". Termine a resposta aí. Na tela aparece um cartão com os '
                . 'botões Confirmar e Cancelar; quando ele confirmar, o sistema executa sozinho e te mostra o resultado.',
        ], [['type' => 'pending', 'id' => $id, 'label' => $what . (isset($details) ? ":\n{$details}" : '') . (isset($lines) ? "\n{$lines}" : '')]]];
    }

    /** Roda uma ação que o personal confirmou. */
    public function runPending(string $id, array &$data): ?array
    {
        $p = $data['pending'][$id] ?? null;
        unset($data['pending'][$id]);
        if (!$p) {
            return null;
        }
        if (now()->timestamp - (int) $p['at'] > AssessorStore::PENDING_TTL_MIN * 60) {
            return ['label' => $p['label'], 'result' => $this->fail('expired', 'A confirmação venceu (mais de 30 minutos). Nada foi feito.')];
        }

        return ['label' => $p['label'], 'result' => $this->execute($p['call'], $data)];
    }

    /** Valida o que a IA mandou e deixa sempre na mesma forma. */
    private function normalize(array $params, array $data): array
    {
        $extra = array_diff(array_keys($params), ['method', 'path', 'query', 'json', 'files']);
        if ($extra) {
            return $this->fail('bad_args', 'parâmetro não aceito: ' . implode(', ', $extra));
        }
        $method = strtoupper((string) ($params['method'] ?? ''));
        $path = $params['path'] ?? null;
        if (!in_array($method, self::METHODS, true)) {
            return $this->fail('bad_method');
        }
        if (!self::allowedRoute($path) && $path !== 'confirmar') {
            return $this->fail('bad_route');
        }

        $json = $params['json'] ?? [];
        if (is_string($json)) {
            $json = trim($json) === '' ? [] : json_decode($json, true);
        }
        if (!is_array($json) || ($json && array_is_list($json))) {
            return $this->fail('bad_json');
        }

        $query = ltrim((string) ($params['query'] ?? ''), '?');
        parse_str($query, $q);
        // O Laravel troca o método da chamada se receber "_method": uma chamada livre poderia virar outra.
        if (array_key_exists('_method', $json) || array_key_exists('_method', $q)) {
            return $this->fail('bad_args', '_method não é aceito');
        }

        $files = $params['files'] ?? [];
        if (!is_array($files) || count($files) > self::MAX_FILES) {
            return $this->fail('bad_file_arg');
        }
        $clean = [];
        foreach ($files as $f) {
            $field = (string) ($f['field'] ?? '');
            $anexo = (string) ($f['anexo'] ?? $f['path'] ?? '');
            if (!preg_match('/^[\w\[\]-]{1,60}$/', $field)) {
                return $this->fail('bad_file_arg');
            }
            if (!isset($data['attachments'][$anexo])) {
                return $this->fail('file_not_found', "Não achei o anexo {$anexo} nesta conversa. Use só fotos que o personal mandou aqui.") + ['field' => $field];
            }
            $clean[] = ['field' => $field, 'anexo' => $anexo];
        }

        return ['method' => $method, 'path' => $path, 'json' => $json, 'query' => http_build_query($q), 'files' => $clean];
    }

    /** Roda a rota da API do assessor dentro do Laravel, como o personal logado. */
    private function execute(array $call, array $data): array
    {
        $outer = request();
        $method = $call['method'];
        $httpMethod = $method;
        $server = [
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_HOST' => $outer->getHttpHost(),
            'HTTPS' => $outer->isSecure() ? 'on' : 'off',
            'SERVER_PORT' => $outer->getPort(),
            'REMOTE_ADDR' => $outer->ip(),
        ];
        $params = [];
        $content = null;
        $files = [];

        if ($call['files'] && $method !== 'GET') {
            $params = $call['json'];
            foreach ($call['files'] as $f) {
                $a = $data['attachments'][$f['anexo']];
                $full = Storage::disk('local')->path($a['path']);
                if (!is_file($full)) {
                    return $this->fail('file_not_found', 'A foto não está mais guardada. Peça para o personal mandar de novo.');
                }
                $up = new UploadedFile($full, $a['name'], $a['mime'], null, true);
                if (str_ends_with($f['field'], '[]')) {
                    $files[substr($f['field'], 0, -2)][] = $up;
                } else {
                    $files[$f['field']] = $up;
                }
            }
            if ($method !== 'POST') {
                $params['_method'] = $method;
                $httpMethod = 'POST';
            }
        } elseif (!in_array($method, ['GET', 'DELETE'], true)) {
            $server['CONTENT_TYPE'] = 'application/json';
            $content = json_encode((object) $call['json'], JSON_UNESCAPED_UNICODE);
        }

        $uri = '/api/assistant/' . $call['path'] . ($call['query'] !== '' ? '?' . $call['query'] : '');
        $sub = Request::create($uri, $httpMethod, $params, [], $files, $server, $content);
        // Marca de confiança: só o próprio servidor coloca isto (não vem de cabeçalho nem do navegador).
        $sub->attributes->set('apex_web_personal', $this->personal);
        $sub->setUserResolver(fn () => Auth::user());

        $app = app();
        $app->instance('request', $sub);
        try {
            $response = app('router')->dispatch($sub);
        } catch (\Throwable $e) {
            $response = app(ExceptionHandler::class)->render($sub, $e);
        } finally {
            $app->instance('request', $outer);
            Auth::setUser($this->personal);
        }

        return $this->readResponse($response);
    }

    private function readResponse(Response $response): array
    {
        $status = $response->getStatusCode();
        $type = (string) $response->headers->get('Content-Type', '');

        if ($response instanceof JsonResponse || str_contains($type, 'json')) {
            $body = $response instanceof JsonResponse ? $response->getData(true) : json_decode((string) $response->getContent(), true);
            if (!is_array($body)) {
                $body = $this->fail('bad_response');
            }
            // Erro interno com APP_DEBUG ligado traz o rastro do PHP: não vai para a IA.
            unset($body['exception'], $body['file'], $body['line'], $body['trace']);

            return ['http_status' => $status, 'ok' => $status < 400 && ($body['ok'] ?? true) !== false] + $body;
        }

        if ($status >= 400) {
            return ['http_status' => $status] + $this->fail('http_error');
        }

        if ($response instanceof BinaryFileResponse) {
            $bytes = (string) file_get_contents($response->getFile()->getPathname());
        } elseif ($response instanceof StreamedResponse) {
            ob_start();
            $response->sendContent();
            $bytes = (string) ob_get_clean();
        } else {
            $bytes = (string) $response->getContent();
        }

        $kind = $response->headers->get('X-Assistant-Kind') ?: (str_contains($type, 'pdf') ? 'pdf' : (str_contains($type, 'sheet') ? 'xlsx' : 'file'));
        $name = 'apex.' . ($kind === 'xlsx' ? 'xlsx' : 'pdf');
        if (preg_match('/filename\*?=(?:UTF-8\'\')?"?([^";]+)"?/i', (string) $response->headers->get('Content-Disposition', ''), $m)) {
            $name = rawurldecode($m[1]);
        }
        $id = $this->store->storeFile($bytes, basename($name));

        return ['ok' => true, 'http_status' => $status, 'kind' => $kind, 'file_id' => $id, 'filename' => basename($name)];
    }

    /** Consulta é retrato do momento: o aviso fica ao lado do dado, para a IA não reaproveitar depois. */
    private function stamp(array $r, string $method): array
    {
        if ($method !== 'GET' || empty($r['ok']) || isset($r['file_id'])) {
            return $r;
        }
        $at = now('America/Sao_Paulo')->format('d/m/Y H:i');

        return $r + [
            'checked_at' => $at,
            'note' => "Retrato de {$at}. O personal pode mudar no painel a qualquer momento: em outra mensagem dele, consulte de novo.",
        ];
    }

    public function cardsFor(array $result): array
    {
        return isset($result['file_id'])
            ? [['type' => 'file', 'id' => $result['file_id'], 'name' => $result['filename'] ?? 'arquivo', 'kind' => $result['kind'] ?? 'pdf']]
            : [];
    }

    private function fail(string $error, ?string $message = null): array
    {
        return ['ok' => false, 'error' => $error] + ($message ? ['message' => $message] : []);
    }
}
