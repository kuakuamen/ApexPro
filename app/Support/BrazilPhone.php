<?php

namespace App\Support;

/**
 * Normalização de telefones brasileiros para casar o número do WhatsApp com users.phone.
 * Aceita com/sem 55, com/sem nono dígito e com máscara: "(45) 99999-8888", "5545999998888", "554599998888".
 */
class BrazilPhone
{
    /** Só dígitos, sem o 55 do país quando houver DDD + número. */
    public static function national(?string $phone): string
    {
        $digits = preg_replace('/\D+/', '', (string) $phone) ?? '';

        if (str_starts_with($digits, '55') && strlen($digits) >= 12) {
            $digits = substr($digits, 2);
        }

        return $digits;
    }

    /**
     * Chave de comparação: DDD + 8 últimos dígitos (ignora o nono dígito).
     * Retorna null quando o número não tem formato brasileiro reconhecível.
     */
    public static function matchKey(?string $phone): ?string
    {
        $national = self::national($phone);

        if (strlen($national) !== 10 && strlen($national) !== 11) {
            return null;
        }

        return substr($national, 0, 2) . substr($national, -8);
    }

    public static function same(?string $a, ?string $b): bool
    {
        $ka = self::matchKey($a);

        return $ka !== null && $ka === self::matchKey($b);
    }

    /** Formato para links wa.me: 55 + DDD + número. */
    public static function whatsapp(?string $phone): ?string
    {
        $national = self::national($phone);

        return (strlen($national) === 10 || strlen($national) === 11) ? '55' . $national : null;
    }
}
