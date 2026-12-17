<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Repasse feito a um afiliado: agrupa as comissões pagas juntas e gera o recibo. */
class AffiliatePayout extends Model
{
    protected $fillable = ['affiliate_id', 'number', 'token', 'total', 'method', 'reference', 'paid_at', 'paid_by'];

    protected function casts(): array
    {
        return ['total' => 'decimal:2', 'paid_at' => 'datetime'];
    }

    public function affiliate()
    {
        return $this->belongsTo(Affiliate::class);
    }

    public function commissions()
    {
        return $this->hasMany(AffiliateCommission::class);
    }

    public function payer()
    {
        return $this->belongsTo(User::class, 'paid_by');
    }

    /** Marca as comissões disponíveis como pagas, uma repasse (e um recibo) por afiliado. */
    public static function payCommissions(array $ids, ?int $paidBy, ?string $reference = null): \Illuminate\Support\Collection
    {
        return DB::transaction(function () use ($ids, $paidBy, $reference) {
            $commissions = AffiliateCommission::whereIn('id', $ids)->where('status', 'disponivel')->lockForUpdate()->get();

            return $commissions->groupBy('affiliate_id')->map(function ($items, $affiliateId) use ($paidBy, $reference) {
                $payout = self::create([
                    'affiliate_id' => $affiliateId,
                    'number' => self::nextNumber(),
                    'token' => Str::random(48),
                    'total' => $items->sum('amount'),
                    'method' => 'pix',
                    'reference' => $reference ? Str::limit(trim($reference), 250, '') : null,
                    'paid_at' => now(),
                    'paid_by' => $paidBy,
                ]);
                AffiliateCommission::whereIn('id', $items->pluck('id'))->update([
                    'status' => 'pago', 'paid_at' => now(), 'paid_by' => $paidBy,
                    'affiliate_payout_id' => $payout->id, 'updated_at' => now(),
                ]);

                return $payout;
            })->values();
        });
    }

    public static function nextNumber(): string
    {
        $year = now()->year;
        $count = self::where('number', 'like', $year . '-%')->count();

        do {
            $number = $year . '-' . str_pad((string) ++$count, 4, '0', STR_PAD_LEFT);
        } while (self::where('number', $number)->exists());

        return $number;
    }

    public function publicUrl(): string
    {
        return route('affiliates.receipt.public', $this->token);
    }

    /** Link do WhatsApp com a mensagem pronta (quem envia é o admin, no próprio WhatsApp). */
    public function whatsappUrl(): ?string
    {
        $user = $this->affiliate?->user;
        $digits = preg_replace('/\D+/', '', (string) $user?->phone);
        if ($digits === '') {
            return null;
        }
        if (strlen($digits) <= 11) {
            $digits = '55' . ltrim($digits, '0');
        }
        $first = Str::of($user->name)->before(' ');
        $total = 'R$ ' . number_format((float) $this->total, 2, ',', '.');
        $text = "Oi, {$first}! Fiz o Pix de {$total} da sua comissão de afiliado do Apex. Segue o recibo nº {$this->number}: {$this->publicUrl()}";

        return 'https://wa.me/' . $digits . '?text=' . rawurlencode($text);
    }
}
