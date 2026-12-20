<?php

namespace App\Services\Assessor;

use App\Models\User;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

/**
 * O "cérebro" do assessor no painel: Gemini com uma única ferramenta (apex_api), as mesmas regras do assessor do
 * WhatsApp (assistente-whatsapp/agent/...) e as diferenças do painel por cima.
 */
class AssessorChat
{
    private const MAX_STEPS = 10;
    private const MODELS = ['gemini-2.5-flash', 'gemini-2.5-flash-lite'];

    private AssessorStore $store;
    private AssessorApi $api;

    public function __construct(private User $personal)
    {
        $this->store = new AssessorStore($personal);
        $this->api = new AssessorApi($personal, $this->store);
    }

    public function store(): AssessorStore
    {
        return $this->store;
    }

    /**
     * Mensagem do personal (texto e/ou fotos). Devolve as entradas novas da tela.
     *
     * @param \Illuminate\Http\UploadedFile[] $photos
     */
    public function send(string $text, array $photos = []): array
    {
        $data = $this->store->load();
        $new = [];
        $text = trim($text);

        $ids = [];
        foreach ($photos as $photo) {
            $a = $this->store->storeAttachment($photo);
            $data['attachments'][$a['id']] = $a;
            $ids[] = $a['id'];
        }

        $new[] = ['role' => 'user', 'text' => $text, 'photos' => count($ids)];

        // "sim" com ação esperando = confirmar tudo. Qualquer outra coisa cancela o que esperava (igual ao WhatsApp).
        $notes = [];
        if ($data['pending']) {
            if ($ids === [] && self::isNeutral($text)) {
                // "obrigado", "valeu": não confirma nem cancela.
            } elseif ($ids === [] && self::isYes($text)) {
                foreach (array_keys($data['pending']) as $pid) {
                    $done = $this->api->runPending($pid, $data);
                    if ($done) {
                        $notes[] = $this->resultNote($done);
                        $new[] = ['role' => 'system', 'text' => (empty($done['result']['ok']) ? 'Não deu certo: ' : 'Confirmado: ') . $done['label'], 'resolved' => $pid];
                        $new = array_merge($new, $this->cards($this->api->cardsFor($done['result'])));
                    }
                }
            } else {
                foreach ($data['pending'] as $pid => $p) {
                    $new[] = ['role' => 'system', 'text' => 'Cancelado: ' . $p['label'], 'resolved' => $pid];
                }
                $notes[] = '[Sistema: o personal mandou outra mensagem, então as ações que esperavam confirmação foram canceladas. Nada delas foi gravado.]';
                $data['pending'] = [];
            }
        }

        $parts = [];
        $body = $text !== '' ? $text : '(sem texto)';
        foreach ($ids as $i => $id) {
            $a = $data['attachments'][$id];
            $body .= "\n[foto anexada " . ($i + 1) . ": anexo={$id} ({$a['name']})]";
        }
        if ($notes) {
            $body .= "\n\n" . implode("\n", $notes);
        }
        $parts[] = ['text' => $body];

        $data['transcript'] = array_merge($data['transcript'], $new);
        $reply = $this->turn($data, $parts, $ids);
        $data['transcript'] = array_merge($data['transcript'], $reply);
        $this->store->save($data);

        return array_merge($new, $reply);
    }

    /** Botão Confirmar / Cancelar do cartão. */
    public function decide(string $pendingId, bool $confirm): array
    {
        $data = $this->store->load();
        $p = $data['pending'][$pendingId] ?? null;
        if (!$p) {
            return [['role' => 'system', 'text' => 'Essa ação não está mais esperando confirmação (já foi feita, cancelada ou venceu).', 'resolved' => $pendingId]];
        }

        if (!$confirm) {
            unset($data['pending'][$pendingId]);
            $new = [['role' => 'system', 'text' => 'Cancelado: ' . $p['label'], 'resolved' => $pendingId]];
            $data['contents'][] = ['role' => 'user', 'parts' => [['text' => "[O personal tocou em Cancelar: {$p['label']}. Nada foi gravado.]"]]];
            $data['contents'][] = ['role' => 'model', 'parts' => [['text' => 'Ok, cancelei. Nada foi gravado.']]];
            $new[] = ['role' => 'assistant', 'text' => 'Ok, cancelei. Nada foi gravado.'];
            $data['transcript'] = array_merge($data['transcript'], $new);
            $this->store->save($data);

            return $new;
        }

        $done = $this->api->runPending($pendingId, $data);
        $new = [['role' => 'system', 'text' => (empty($done['result']['ok']) ? 'Não deu certo: ' : 'Confirmado: ') . $done['label'], 'resolved' => $pendingId]];
        $new = array_merge($new, $this->cards($this->api->cardsFor($done['result'])));
        $data['transcript'] = array_merge($data['transcript'], $new);

        $reply = $this->turn($data, [['text' => "[O personal tocou em Confirmar]\n" . $this->resultNote($done)]], []);
        $data['transcript'] = array_merge($data['transcript'], $reply);
        $this->store->save($data);

        return array_merge($new, $reply);
    }

    private function resultNote(array $done): string
    {
        $json = json_encode($done['result'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return "[Sistema: ação confirmada pelo personal e executada agora: {$done['label']}. Resultado: {$json}. "
            . 'Conte o resultado ao personal. Só diga que foi feito se ok for true.]';
    }

    /** Um turno da IA: chama o Gemini, roda as ferramentas que ele pedir e devolve as entradas da tela. */
    private function turn(array &$data, array $userParts, array $imageIds): array
    {
        $contents = $data['contents'];
        $contents[] = ['role' => 'user', 'parts' => $userParts];
        $live = $contents;

        // As fotos vão para a IA só no turno em que chegaram (o histórico guarda só a referência).
        if ($imageIds) {
            $i = count($live) - 1;
            foreach ($imageIds as $id) {
                $a = $data['attachments'][$id];
                $bytes = Storage::disk('local')->get($a['path']);
                if ($bytes !== null && strlen($bytes) <= 7 * 1024 * 1024) {
                    $live[$i]['parts'][] = ['inlineData' => ['mimeType' => $a['mime'], 'data' => base64_encode($bytes)]];
                }
            }
        }

        $screen = [];
        $finalText = '';

        for ($step = 0; $step < self::MAX_STEPS; $step++) {
            try {
                $content = $this->callGemini($live);
            } catch (\Throwable $e) {
                Log::warning('Assessor web: falha no Gemini', ['user_id' => $this->personal->id, 'error' => $e->getMessage()]);
                $finalText = 'A IA está ocupada agora. Tente de novo em alguns minutos.';
                break;
            }

            $parts = $content['parts'] ?? [];
            foreach ($parts as &$p) {
                // JSON: "args": {} precisa continuar objeto ao voltar no histórico (o PHP viraria lista vazia).
                if (isset($p['functionCall']) && empty($p['functionCall']['args'])) {
                    $p['functionCall']['args'] = new \stdClass();
                }
            }
            unset($p);
            $live[] = ['role' => 'model', 'parts' => $parts];
            $contents[] = ['role' => 'model', 'parts' => $parts];

            $calls = array_values(array_filter($parts, fn ($p) => isset($p['functionCall'])));
            if (!$calls) {
                foreach ($parts as $p) {
                    if (isset($p['text']) && empty($p['thought'])) {
                        $finalText .= $p['text'];
                    }
                }
                break;
            }

            $responses = [];
            foreach ($calls as $c) {
                $args = (array) ($c['functionCall']['args'] ?? []);
                if (($c['functionCall']['name'] ?? '') !== 'apex_api') {
                    $result = ['ok' => false, 'error' => 'unknown_tool'];
                    $cards = [];
                } else {
                    try {
                        [$result, $cards] = $this->api->run($args, $data);
                    } catch (\Throwable $e) {
                        Log::error('Assessor web: erro na ferramenta', ['user_id' => $this->personal->id, 'args' => $args, 'error' => $e->getMessage()]);
                        [$result, $cards] = [['ok' => false, 'error' => 'tool_error'], []];
                    }
                }
                if ($result === [] || array_is_list($result)) {
                    $result = ['result' => $result];
                }
                $screen = array_merge($screen, $this->cards($cards));
                $responses[] = ['functionResponse' => ['name' => 'apex_api', 'response' => $result]];
            }
            $live[] = ['role' => 'user', 'parts' => $responses];
            $contents[] = ['role' => 'user', 'parts' => $responses];
        }

        $finalText = trim($finalText);
        if ($finalText === '') {
            $finalText = 'Não consegui terminar agora. Pode repetir o pedido?';
        }
        // O histórico sempre fecha com uma fala da IA (falha, limite de passos ou resposta só com raciocínio).
        $last = end($contents);
        $closed = ($last['role'] ?? '') === 'model' && collect($last['parts'] ?? [])->contains(fn ($p) => isset($p['text']) && empty($p['thought']));
        if (!$closed) {
            $contents[] = ['role' => 'model', 'parts' => [['text' => $finalText]]];
        }
        $data['contents'] = $contents;

        // Texto antes, cartões (confirmar, PDF) logo abaixo.
        return array_merge([['role' => 'assistant', 'text' => $finalText]], $screen);
    }

    private function cards(array $cards): array
    {
        return array_map(fn ($c) => ['role' => 'card'] + $c, $cards);
    }

    private function callGemini(array $contents): array
    {
        $keys = array_values(array_filter([
            config('services.gemini.api_key'),
            config('services.gemini.api_key_2'),
            config('services.gemini.api_key_3'),
        ]));
        if (!$keys) {
            throw new \RuntimeException('GEMINI_API_KEY não configurada.');
        }

        $combos = [];
        foreach ($keys as $k) {
            $combos[] = [$k, self::MODELS[0]];
        }
        $combos[] = [end($keys), self::MODELS[1]];

        $body = [
            'systemInstruction' => ['parts' => [['text' => $this->systemPrompt()]]],
            'contents' => $contents,
            'tools' => [['functionDeclarations' => [$this->toolDeclaration()]]],
            'generationConfig' => ['temperature' => 0.3],
        ];

        $last = null;
        foreach ($combos as [$key, $model]) {
            $res = Http::withHeaders(['x-goog-api-key' => $key])
                ->timeout(90)
                ->post("https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent", $body);

            if ($res->successful()) {
                $content = $res->json('candidates.0.content');
                if (is_array($content) && !empty($content['parts'])) {
                    return $content;
                }
                $last = 'resposta vazia (' . ($res->json('candidates.0.finishReason') ?? 'sem motivo') . ')';
                continue;
            }
            $last = $res->status() . ' ' . substr($res->body(), 0, 300);
            if (!in_array($res->status(), [429, 500, 503], true)) {
                break;
            }
        }

        throw new \RuntimeException('Gemini: ' . $last);
    }

    private function toolDeclaration(): array
    {
        return [
            'name' => 'apex_api',
            'description' => 'Consulta e altera dados do personal logado (alunos, avaliações, treinos, dietas, evolução, agenda, financeiro, biblioteca). '
                . 'Tudo que grava, altera ou exclui só roda depois que o personal confirma na tela.',
            'parameters' => [
                'type' => 'OBJECT',
                'properties' => [
                    'method' => ['type' => 'STRING', 'enum' => AssessorApi::METHODS],
                    'path' => ['type' => 'STRING', 'description' => 'Caminho sem barra no início. Ex.: financial/due-today'],
                    'query' => ['type' => 'STRING', 'description' => 'Ex.: status=open&due_date=2026-12-15'],
                    'json' => ['type' => 'STRING', 'description' => 'Dados em texto JSON. Ex.: {"payment_method":"pix"}'],
                    'files' => [
                        'type' => 'ARRAY',
                        'description' => 'Fotos anexadas nesta conversa',
                        'items' => [
                            'type' => 'OBJECT',
                            'properties' => [
                                'field' => ['type' => 'STRING', 'description' => 'Ex.: photo_front, photo_side_right, photo_side_left, photo_back, photo_extra[]'],
                                'anexo' => ['type' => 'STRING', 'description' => 'O id do anexo, como aparece em [foto anexada: anexo=...]'],
                            ],
                            'required' => ['field', 'anexo'],
                        ],
                    ],
                ],
                'required' => ['method', 'path'],
            ],
        ];
    }

    private function systemPrompt(): string
    {
        $base = '';
        foreach (['assistente-whatsapp/agent/plugin-apex/AGENTS.proposta.md', 'assistente-whatsapp/agent/AGENTS.md'] as $rel) {
            if (is_file(base_path($rel))) {
                $base = (string) file_get_contents(base_path($rel));
                break;
            }
        }

        $now = now('America/Sao_Paulo');
        $dias = ['domingo', 'segunda-feira', 'terça-feira', 'quarta-feira', 'quinta-feira', 'sexta-feira', 'sábado'];
        $name = $this->personal->name;

        $web = <<<TXT
# VOCÊ ESTÁ NO PAINEL DO APEXPRO (ABA "MEU ASSESSOR")

Nesta conversa o personal {$name} fala com você pelo painel do ApexPro, no computador ou no celular, e não pelo WhatsApp.
Agora: {$dias[$now->dayOfWeek]}, {$now->format('d/m/Y H:i')} (horário de Brasília).

Todas as regras abaixo (do assessor do WhatsApp) valem, com estas diferenças, que têm prioridade:
- O personal já está identificado pelo login. Ignore tudo sobre número de WhatsApp, remetente e a resposta not_registered.
- Chame o sistema só pela ferramenta apex_api (method, path, query, json, files). Onde as regras mostram
  "node ... apex.mjs" ou "--json/--query/--file", use os parâmetros equivalentes da ferramenta.
- Fotos: cada foto que o personal manda aparece como "[foto anexada N: anexo=<id> (nome)]" e você também vê a imagem.
  Em files use {"field":"photo_front","anexo":"<id>"} (o campo anexo no lugar de path). Só anexos desta conversa.
- PDF ou planilha: quando a resposta trouxer file_id, NÃO escreva MEDIA: nem caminho. O botão para baixar aparece
  sozinho na tela, logo abaixo da sua mensagem. Diga só algo como "O PDF está aqui embaixo."
- Confirmação: quando a resposta vier com needs_confirmation, a tela mostra um cartão com o resumo e os botões
  Confirmar e Cancelar. Mostre o resumo em poucas linhas e termine com "Confirma?". NÃO chame "confirmar": quem
  executa é o botão ou o "sim" do personal, e o sistema te avisa o resultado numa mensagem "[Sistema: ...]".
- Mensagens entre colchetes começando com [Sistema: ...] ou [O personal tocou em ...] vêm do painel, não foram
  digitadas pelo personal.
- Pode usar listas com hífen e **negrito** curto. Sem tabelas e sem títulos com #.
- O personal pode ditar por áudio; o texto chega já transcrito e pode ter erros de transcrição. Se um nome ou número
  parecer estranho, confirme antes de usar.
- Na primeira mensagem da conversa, siga o "INÍCIO DE CONVERSA" das regras (GET me) só se o personal só cumprimentou;
  se ele já pediu algo, faça o pedido direto.

---

TXT;

        return $web . ($base !== '' ? $base : "Você é o Apex, assistente do personal trainer. Use a ferramenta apex_api para tudo; nunca invente dados.");
    }

    public static function isNeutral(string $text): bool
    {
        $t = trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', mb_strtolower($text)));

        return $t !== '' && (bool) preg_match('/^(?:(?:por favor|muito obrigado|muito obrigada|obrigado|obrigada|valeu|vlw|apex|tudo) ?)+$/u', $t);
    }

    /** "sim", "pode", "confirmo"... só quando a mensagem INTEIRA é confirmação. Na dúvida, não. */
    public static function isYes(string $text): bool
    {
        if ($text === '' || mb_strlen($text) > 200 || str_contains($text, '?')) {
            return false;
        }
        $t = mb_strtolower($text);
        $t = strtr($t, ['á' => 'a', 'à' => 'a', 'â' => 'a', 'ã' => 'a', 'é' => 'e', 'ê' => 'e', 'í' => 'i', 'ó' => 'o', 'ô' => 'o', 'õ' => 'o', 'ú' => 'u', 'ç' => 'c']);
        $t = str_replace(['👍', '👌', '✅', '✔️', '✔'], ' sim ', $t);
        $words = trim(preg_replace('/[^\p{L}\p{N}]+/u', ' ', $t));
        if ($words === '') {
            return false;
        }
        $yes = 'sim sim|sim|ss|s|isso mesmo|isso ai|isso|confirmo|confirmado|confirmada|confirma|confirmar|pode sim|pode ser|'
            . 'pode (?:fazer|aprovar|salvar|gravar|cadastrar|excluir|apagar|lancar|anotar|marcar|adicionar|alterar|mudar|trocar|confirmar|dar baixa|mandar ver)|'
            . 'pode|okay|ok|blz|beleza|certo|certinho|correto|exato|exatamente|claro|com certeza|perfeito|fechado|aprovo|aprovado|aprovada|aprova|'
            . 'aprovar|positivo|ta certo|esta certo|ta bom|ta otimo|manda ver|bora';
        $filler = 'por favor|por gentileza|muito obrigado|muito obrigada|obrigado|obrigada|valeu|vlw|apex|entao|ai|la|tudo';
        $w = $words . ' ';

        return (bool) preg_match("/^(?:(?:{$yes}|{$filler}) )+$/u", $w)
            && (bool) preg_match("/(?:^| )(?:{$yes}) /u", $w);
    }
}
