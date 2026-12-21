<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

/** Serviço avulso que o personal vende (aula avulsa, avaliação...). Lançar um serviço gera um pagamento só, fora do plano do aluno. */
class Service extends Model
{
    protected $fillable = ['personal_id', 'name', 'description', 'price', 'active'];

    protected function casts(): array
    {
        return ['price' => 'decimal:2', 'active' => 'boolean'];
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    /** Lança o serviço para o aluno. O nome fica gravado no pagamento: mudar ou excluir o serviço não altera o histórico. */
    public function charge(int $studentId, float $amount, string $date, bool $paid, ?string $method): Payment
    {
        $due = Carbon::parse($date)->startOfDay();

        return Payment::create([
            'student_plan_id' => null,
            'service_id'      => $this->id,
            'student_id'      => $studentId,
            'personal_id'     => $this->personal_id,
            'amount'          => $amount,
            'due_date'        => $due->toDateString(),
            'paid_at'         => $paid ? Carbon::today() : null,
            'status'          => $paid ? 'paid' : ($due->lt(Carbon::today()) ? 'overdue' : 'pending'),
            'payment_method'  => $paid ? $method : null,
            'notes'           => $this->name,
        ]);
    }
}
