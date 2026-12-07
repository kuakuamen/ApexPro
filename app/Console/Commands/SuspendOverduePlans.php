<?php

namespace App\Console\Commands;

use App\Models\StudentPlan;
use Illuminate\Console\Command;

class SuspendOverduePlans extends Command
{
    protected $signature   = 'financial:suspend-overdue';
    protected $description = 'Bloqueia alunos no dia seguinte ao vencimento sem pagamento (regra em StudentPlan::applyOverdueRules)';

    public function handle(): void
    {
        $r = StudentPlan::applyOverdueRules();

        $this->info("Pagamentos marcados como vencidos : {$r['payments_overdue']}");
        $this->info("Alunos bloqueados (venceu e não pagou): {$r['blocked']}");
        $this->info("Cobranças que faltavam (criadas)   : {$r['charges_created']}");
    }
}
