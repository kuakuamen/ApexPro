<?php

namespace App\Services\ApexPay;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Chamadas HTTP ao Asaas com a chave de uma conta (a do Apex ou a subconta do personal). */
class AsaasClient
{
    public function __construct(private readonly ?string $apiKey) {}

    public static function isProduction(): bool
    {
        return config('apexpay.asaas.env') === 'production';
    }

    public function get(string $path, array $query = []): array
    {
        return $this->send('get', $path, $query);
    }

    public function post(string $path, array $data): array
    {
        return $this->send('post', $path, $data);
    }

    public function put(string $path, array $data): array
    {
        return $this->send('put', $path, $data);
    }

    /** Apaga no Asaas. Não achar também vale: o que importa é não existir mais. */
    public function delete(string $path): void
    {
        $this->send('delete', $path, [], [404]);
    }

    private function send(string $verb, string $path, array $data, array $accept = []): array
    {
        if (empty($this->apiKey)) {
            throw new GatewayException('O recebimento pelo app ainda não está configurado.');
        }
        try {
            $r = Http::withHeaders(['access_token' => $this->apiKey])->acceptJson()->timeout($verb === 'get' ? 12 : 30)
                ->baseUrl(self::isProduction() ? 'https://api.asaas.com/v3' : 'https://api-sandbox.asaas.com/v3')
                ->{$verb}($path, $data);
        } catch (ConnectionException) {
            throw new GatewayException('Não conseguimos falar com o Asaas agora. Tente de novo em alguns minutos.');
        }
        if (! $r->successful() && ! in_array($r->status(), $accept, true)) {
            // Só status e erros: o corpo enviado tem dados pessoais.
            $errors = json_encode($r->json('errors') ?? $r->json('message'), JSON_UNESCAPED_UNICODE);
            // O Asaas repete o e-mail ou o documento na mensagem
            $errors = preg_replace(['/[^\s"]+@[^\s"]+/u', '/\d[\d.\/-]{9,}\d/'], ['[e-mail]', '[número]'], (string) $errors);
            Log::error('Apex Pay: Asaas recusou', ['verb' => $verb, 'path' => $path, 'status' => $r->status(), 'errors' => $errors]);
            $why = $r->clientError() && $r->status() !== 401 ? $r->json('errors.0.description') : null;
            throw new GatewayException($why ? "O Asaas respondeu: {$why}" : 'O Asaas não conseguiu concluir agora. Tente de novo em alguns minutos.');
        }

        return (array) $r->json();
    }
}
