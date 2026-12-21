<?php

namespace App\Services;

use App\Models\PushSubscription;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Notificação no celular do aluno (Web Push), feita só com o openssl do PHP, sem biblioteca nova.
 * - VAPID (RFC 8292): JWT ES256 assinado com a chave do Apex (VAPID_PRIVATE_KEY, PEM em base64).
 * - Conteúdo criptografado com aes128gcm (RFC 8291), que é o que Chrome, Firefox, Edge e Safari (iPhone) aceitam.
 * Custo: zero. Quem entrega é o serviço de push do próprio navegador.
 */
class WebPush
{
    private const SPKI_P256_PREFIX = '3059301306072a8648ce3d020106082a8648ce3d030107034200';

    public static function enabled(): bool
    {
        return self::privateKeyPem() !== null;
    }

    /** Chave pública para o navegador assinar (base64url do ponto 04||x||y). */
    public static function publicKey(): ?string
    {
        $pem = self::privateKeyPem();
        if (! $pem) {
            return null;
        }
        $d = openssl_pkey_get_details(openssl_pkey_get_private($pem));

        return self::b64u(self::rawPublic($d));
    }

    /** Gera um par novo (para o .env). Devolve o valor de VAPID_PRIVATE_KEY. */
    public static function generatePrivateKey(): string
    {
        $k = self::newKey();
        openssl_pkey_export($k, $pem, null, self::sslOptions());

        return base64_encode($pem);
    }

    /**
     * Manda para uma inscrição. Devolve true se o serviço aceitou.
     * Inscrição que não existe mais (404/410) é apagada.
     */
    public static function send(PushSubscription $sub, array $payload, int $ttl = 86400): bool
    {
        if (! self::enabled()) {
            return false;
        }
        try {
            $body = self::encrypt(json_encode($payload, JSON_UNESCAPED_UNICODE), $sub->p256dh, $sub->auth);
            $res = Http::timeout(15)
                ->withHeaders([
                    'Authorization' => self::vapidHeader($sub->endpoint),
                    'Content-Encoding' => 'aes128gcm',
                    'Content-Type' => 'application/octet-stream',
                    'TTL' => (string) $ttl,
                    'Urgency' => 'normal',
                ])
                ->withBody($body, 'application/octet-stream')
                ->post($sub->endpoint);
        } catch (\Throwable $e) {
            Log::warning('WebPush falhou: ' . $e->getMessage(), ['sub' => $sub->id]);

            return false;
        }

        if (in_array($res->status(), [404, 410], true)) {
            $sub->delete();

            return false;
        }
        if ($res->successful()) {
            $sub->forceFill(['last_success_at' => now()])->save();

            return true;
        }
        Log::warning('WebPush recusado', ['sub' => $sub->id, 'status' => $res->status(), 'body' => mb_substr($res->body(), 0, 300)]);

        return false;
    }

    /** aes128gcm: salt(16) | rs(4) | idlen(1) | chave pública temporária(65) | conteúdo cifrado + tag. */
    public static function encrypt(string $plain, string $p256dh, string $auth): string
    {
        $uaPublic = self::b64uDecode($p256dh);
        $authSecret = self::b64uDecode($auth);
        if (strlen($uaPublic) !== 65 || strlen($authSecret) < 16) {
            throw new \InvalidArgumentException('Inscrição de notificação inválida.');
        }

        $local = self::newKey();
        $asPublic = self::rawPublic(openssl_pkey_get_details($local));
        $peer = openssl_pkey_get_public(self::publicPem($uaPublic));
        $ecdh = openssl_pkey_derive($peer, $local, 32);
        if ($ecdh === false) {
            throw new \RuntimeException('Falha no ECDH da notificação.');
        }

        $ikm = hash_hkdf('sha256', $ecdh, 32, "WebPush: info\0" . $uaPublic . $asPublic, $authSecret);
        $salt = random_bytes(16);
        $cek = hash_hkdf('sha256', $ikm, 16, "Content-Encoding: aes128gcm\0", $salt);
        $nonce = hash_hkdf('sha256', $ikm, 12, "Content-Encoding: nonce\0", $salt);

        $cipher = openssl_encrypt($plain . "\x02", 'aes-128-gcm', $cek, OPENSSL_RAW_DATA, $nonce, $tag);

        return $salt . pack('N', 4096) . chr(65) . $asPublic . $cipher . $tag;
    }

    private static function vapidHeader(string $endpoint): string
    {
        $u = parse_url($endpoint);
        $aud = $u['scheme'] . '://' . $u['host'] . (isset($u['port']) ? ':' . $u['port'] : '');
        $sub = (string) config('services.webpush.subject') ?: 'mailto:contato@apexproai.com.br';
        $head = self::b64u(json_encode(['typ' => 'JWT', 'alg' => 'ES256']));
        $claims = self::b64u(json_encode(['aud' => $aud, 'exp' => time() + 12 * 3600, 'sub' => $sub], JSON_UNESCAPED_SLASHES));
        openssl_sign("{$head}.{$claims}", $der, self::privateKeyPem(), OPENSSL_ALGO_SHA256);

        return 'vapid t=' . "{$head}.{$claims}." . self::b64u(self::derToRaw($der)) . ', k=' . self::publicKey();
    }

    /** Assinatura ECDSA em DER (SEQUENCE de dois INTEGER) para os 64 bytes r||s que o JWT pede. */
    private static function derToRaw(string $der): string
    {
        $pos = 2;
        if (ord($der[1]) & 0x80) {
            $pos += ord($der[1]) & 0x7f;
        }
        $out = '';
        for ($i = 0; $i < 2; $i++) {
            $len = ord($der[$pos + 1]);
            $int = substr($der, $pos + 2, $len);
            $out .= str_pad(ltrim($int, "\x00"), 32, "\x00", STR_PAD_LEFT);
            $pos += 2 + $len;
        }

        return $out;
    }

    private static function newKey(): \OpenSSLAsymmetricKey
    {
        $k = openssl_pkey_new(['curve_name' => 'prime256v1', 'private_key_type' => OPENSSL_KEYTYPE_EC] + self::sslOptions());
        if ($k === false) {
            throw new \RuntimeException('openssl não conseguiu gerar a chave da notificação.');
        }

        return $k;
    }

    /** No Windows o PHP não acha o openssl.cnf sozinho; no servidor (Linux) não precisa. */
    private static function sslOptions(): array
    {
        if (getenv('OPENSSL_CONF')) {
            return [];
        }
        $cnf = dirname(PHP_BINARY) . '/extras/ssl/openssl.cnf';

        return is_file($cnf) ? ['config' => $cnf] : [];
    }

    private static function rawPublic(array $details): string
    {
        return "\x04" . str_pad($details['ec']['x'], 32, "\x00", STR_PAD_LEFT) . str_pad($details['ec']['y'], 32, "\x00", STR_PAD_LEFT);
    }

    private static function publicPem(string $raw): string
    {
        return "-----BEGIN PUBLIC KEY-----\n" . chunk_split(base64_encode(hex2bin(self::SPKI_P256_PREFIX) . $raw), 64, "\n") . "-----END PUBLIC KEY-----\n";
    }

    private static function privateKeyPem(): ?string
    {
        $v = trim((string) config('services.webpush.private_key'));
        if ($v === '') {
            return null;
        }
        $pem = str_contains($v, 'BEGIN') ? $v : base64_decode($v, true);

        return $pem && openssl_pkey_get_private($pem) ? $pem : null;
    }

    public static function b64u(string $bin): string
    {
        return rtrim(strtr(base64_encode($bin), '+/', '-_'), '=');
    }

    public static function b64uDecode(string $s): string
    {
        return (string) base64_decode(strtr($s, '-_', '+/') . str_repeat('=', (4 - strlen($s) % 4) % 4));
    }
}
