<?php

namespace App\Exports;

use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Planilha do relatório financeiro: recebidos e em aberto do período. Valores como número, para somar no Excel. */
class FinancialReportExport implements FromCollection, WithHeadings, WithTitle, WithStyles
{
    public function __construct(private Collection $payments) {}

    public function collection(): Collection
    {
        $metodo = ['pix' => 'Pix', 'cartao' => 'Cartão', 'dinheiro' => 'Dinheiro', 'outro' => 'Outro'];

        return $this->payments->map(function ($p) use ($metodo) {
            $orig = (float) ($p->original_amount ?? $p->amount);
            $late = $p->status === 'overdue' || ($p->status === 'pending' && $p->due_date?->lt(today()));

            return [
                $p->student->name ?? '—',
                $p->studentPlan?->financialPlan?->name ?? ($p->student_plan_id ? '—' : ($p->service_id ? 'Serviço' : 'Avulso') . ($p->notes ? ' · ' . $p->notes : '')),
                $p->due_date?->format('d/m/Y') ?? '—',
                $p->paid_at?->format('d/m/Y') ?? '—',
                round($orig, 2),
                round(max(0, $orig - (float) $p->amount), 2),
                round((float) $p->amount, 2),
                $p->status === 'paid' ? 'Pago' : ($late ? 'Vencido' : 'A vencer'),
                $metodo[$p->payment_method ?? ''] ?? '—',
            ];
        });
    }

    public function headings(): array
    {
        return ['Aluno', 'Plano ou serviço', 'Vencimento', 'Pago em', 'Valor (R$)', 'Desconto (R$)', 'Valor final (R$)', 'Situação', 'Forma'];
    }

    public function title(): string
    {
        return 'Pagamentos';
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]]];
    }
}
