<?php

return [
    // Faturamento do dashboard do admin: só conta pagamentos a partir desta data.
    // Os pagamentos de teste da fase anterior (antes de 17/12/2026) ficam no banco, mas fora da conta.
    'revenue_since' => env('ADMIN_REVENUE_SINCE', '2026-12-17'),
];
