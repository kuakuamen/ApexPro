<?php

/*
 * Apex Pay: financeiro no app do aluno e carteira do personal.
 * Desligado por padrão. O driver "fake" mostra dados de teste; o "asaas" é a integração real.
 */
return [
    'enabled' => (bool) env('APEX_PAY_ENABLED', false),

    // Piloto: e-mails dos personais que já veem o Apex Pay (e os alunos deles), separados por vírgula. Vazio = todos.
    'only_personals' => array_values(array_filter(array_map(fn ($e) => strtolower(trim($e)), explode(',', (string) env('APEX_PAY_ONLY_PERSONALS', ''))))),

    // fake = dados de teste | asaas = integração real (sandbox ou produção, conforme asaas.env)
    'driver' => env('APEX_PAY_DRIVER', 'fake'),

    // Conta do Asaas que recebe o Apex Pay. Sem valor próprio, usa a conta que o Apex já tem (ASAAS_*).
    // Para migrar para uma conta em outro CNPJ, basta preencher APEX_PAY_ASAAS_*.
    'asaas' => [
        'api_key' => env('APEX_PAY_ASAAS_API_KEY', env('ASAAS_API_KEY')),
        'env' => env('APEX_PAY_ASAAS_ENV', env('ASAAS_ENV', 'sandbox')),
        // Carteira (walletId) da conta do Apex: recebe a parte do Apex em cada pagamento
        'wallet_id' => env('APEX_PAY_ASAAS_WALLET_ID'),
        // Endereço público do site para o webhook. Vazio = APP_URL
        'webhook_base' => env('APEX_PAY_WEBHOOK_BASE', env('APP_URL')),
        // Quem o Asaas avisa se o webhook falhar
        'alert_email' => env('APEX_PAY_ALERT_EMAIL', env('MAIL_FROM_ADDRESS')),
        // Quanto o Asaas cobra por pagamento: valor fixo em reais + %. O Apex lê a taxa real de cada conta no
        // Asaas; estes valores (tabela sem a promoção dos 3 primeiros meses) só valem se a consulta falhar.
        'card_cost_fixed' => (float) env('APEX_PAY_CARD_COST_FIXED', 0.49),
        'card_cost_percent' => (float) env('APEX_PAY_CARD_COST_PERCENT', 2.99),
        'pix_cost_fixed' => (float) env('APEX_PAY_PIX_COST_FIXED', 1.99),
        'pix_cost_percent' => (float) env('APEX_PAY_PIX_COST_PERCENT', 0),
    ],

    // Taxas cobradas do personal, em %, sobre o valor bruto
    'card_fee' => (float) env('APEX_PAY_CARD_FEE', 3.99),
    'pix_fee' => (float) env('APEX_PAY_PIX_FEE', 1.99),
    // % ao mês que o Asaas cobra para antecipar, proporcional aos dias. O Apex não ganha nada aqui.
    // Com o Asaas ligado vale a taxa da conta do personal; este valor é só o padrão.
    'anticipation_fee_month' => (float) env('APEX_PAY_ANTICIPATION_FEE_MONTH', 1.25),

    // Em quantos dias o dinheiro fica disponível para o personal
    'card_days' => 32,
    'pix_days' => 1,

    // Limite inicial de antecipação por personal, em reais
    'anticipation_limit' => (float) env('APEX_PAY_ANTICIPATION_LIMIT', 1000),

    // Dias depois do vencimento em que o treino não trava enquanto o cartão automático ainda está sendo cobrado
    'auto_charge_grace_days' => 5,

    // Menor cobrança aceita pelo Asaas, em reais
    'min_charge' => 5,
];
