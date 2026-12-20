<?php

namespace App\Support;

/**
 * Botão "Voltar" que volta para a tela de onde o personal veio (ex.: aba Dietas do aluno),
 * e não sempre para a lista geral.
 *
 * Ordem: ?voltar= da URL (ou do formulário) → página anterior (referer) → fallback.
 * Só aceita caminho do próprio site ("/..."), nunca outro domínio.
 */
class BackUrl
{
    /** Caminho relativo seguro ("/personal/alunos/5?aba=dietas") ou null. */
    public static function safe(?string $url): ?string
    {
        $url = trim((string) $url);
        if ($url === '' || strlen($url) > 500 || ! str_starts_with($url, '/') || str_starts_with($url, '//')
            || str_contains($url, '\\') || preg_match('/[\x00-\x1F\x7F]/', $url)) {
            return null;
        }

        return $url;
    }

    /**
     * Para onde voltar desta página.
     * $own: caminhos da própria tela (ex.: "/dietas/44"); a página anterior que for uma delas
     * (ex.: voltou do editar) é ignorada, para não ficar indo e voltando entre as duas.
     */
    public static function resolve(string $fallback, array $own = []): string
    {
        $request = request();
        $given = self::safe($request->input('voltar')) ?? self::safe($request->hasSession() ? $request->old('voltar') : null);
        if ($given !== null) {
            return $given;
        }

        $referer = (string) $request->headers->get('referer', '');
        $parts = $referer !== '' ? parse_url($referer) : false;
        if ($parts && ($parts['host'] ?? null) === $request->getHost()) {
            $path = $parts['path'] ?? '/';
            $candidate = self::safe($path . (isset($parts['query']) ? '?' . $parts['query'] : ''));
            $isOwn = collect($own)->contains(fn ($p) => $path === $p || str_starts_with($path, rtrim($p, '/') . '/'));
            if ($candidate !== null && ! $isOwn && $path !== $request->getPathInfo() && ! str_starts_with($path, '/login')) {
                return $candidate;
            }
        }

        return $fallback;
    }

    /** Texto do botão: "Voltar para o aluno", "Voltar para dietas"... */
    public static function label(string $back, string $listPath, string $listLabel): string
    {
        $path = parse_url($back, PHP_URL_PATH) ?: $back;
        if (str_starts_with($path, '/personal/alunos/')) {
            return 'Voltar para o aluno';
        }

        return $path === $listPath ? $listLabel : 'Voltar';
    }
}
