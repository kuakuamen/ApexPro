<?php

/*
 * Programa de afiliados do Apex.
 * No começo só aparece para o admin e para os e-mails do piloto; AFFILIATES_ENABLED_FOR_ALL=true libera para todos.
 */
return [
    'enabled_for_all' => (bool) env('AFFILIATES_ENABLED_FOR_ALL', false),

    // Piloto: e-mails (separados por vírgula) que já veem a aba Afiliados e cujo cupom já funciona
    'beta_emails' => array_values(array_filter(array_map(fn ($e) => strtolower(trim($e)), explode(',', (string) env('AFFILIATES_BETA_EMAILS', ''))))),

    // Comissão sobre todas as mensalidades pagas pelo indicado, em %
    'commission_percent' => (float) env('AFFILIATES_COMMISSION_PERCENT', 20),

    // Desconto do cupom, só na primeira cobrança do novo assinante, em %
    'discount_percent' => (float) env('AFFILIATES_DISCOUNT_PERCENT', 10),

    // Dias que a comissão fica "a liberar" (proteção contra estorno) antes de ficar disponível
    'hold_days' => (int) env('AFFILIATES_HOLD_DAYS', 30),

    // Versão e data dos termos do programa (mude a versão quando mudar o texto; o aceite guarda a versão)
    'terms_version' => '1.1',
    'terms_date' => '2026-12-17',

    // Quanto tempo o link de indicação fica guardado no navegador, em dias
    'cookie_days' => (int) env('AFFILIATES_COOKIE_DAYS', 30),
];
