{{-- Janelas "Mudar plano" e "Cancelar assinatura" (abertas pelo rodapé do menu). --}}
@if($apxSub)
    @php $apxPlans = app(\App\Http\Controllers\SubscriptionController::class)->getPlans(); @endphp

    <div id="modal-change-plan" style="z-index:70" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-sm px-4 py-8 overflow-y-auto">
        <div class="apx-modal" style="max-width:720px;">
            <div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:20px;">
                <h3>Pagar por mês ou por ano</h3>
                <button type="button" onclick="document.getElementById('modal-change-plan').classList.add('hidden')" style="color:#8a8aa0;" aria-label="Fechar">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>
            <div style="display:grid;gap:14px;grid-template-columns:repeat(auto-fit,minmax(200px,1fr));">
                @foreach($apxPlans as $plan)
                    <div class="apx-plan-opt {{ $apxSub->plan_id === $plan['id'] ? 'is-current' : '' }}">
                        <div>
                            @if($apxSub->plan_id === $plan['id'])
                                <span class="apx-eyebrow" style="margin-bottom:6px;">Atual</span>
                            @endif
                            <p style="font-weight:800;">{{ $plan['name'] }}</p>
                            <p style="font-size:24px;font-weight:800;margin-top:4px;">R$ {{ number_format($plan['price'], 2, ',', '.') }}<span style="font-size:13px;font-weight:500;color:#8a8aa0;">{{ $plan['period_label'] ?? '/mês' }}</span></p>
                            <p style="font-size:12px;color:#8a8aa0;margin-top:2px;">{{ $plan['students_label'] ?? 'Alunos ilimitados' }}</p>
                        </div>
                        <div style="display:flex;flex-direction:column;gap:8px;margin-top:auto;">
                            <a href="{{ route('subscription.renew.checkout', $plan['id']) }}?method=pix" class="apx-btn-soft">Pagar com PIX</a>
                            <a href="{{ route('subscription.renew.checkout', $plan['id']) }}?method=credit_card" class="apx-btn-soft">Pagar com cartão</a>
                        </div>
                    </div>
                @endforeach
            </div>
            <p style="margin-top:16px;font-size:12px;color:#8a8aa0;text-align:center;">Ao mudar de plano, o novo período começa logo depois do pagamento.</p>
        </div>
    </div>

    <div id="modal-cancel-sub" style="z-index:70" class="hidden fixed inset-0 z-50 flex items-center justify-center bg-black/70 backdrop-blur-sm px-4">
        <div class="apx-modal" style="max-width:440px;">
            <h3>Cancelar assinatura?</h3>
            <p style="margin-top:8px;font-size:14px;color:#55556a;line-height:1.55;">
                @if($apxPendingReactivation)
                    A reativação pendente será cancelada e <strong style="color:#e11d48;">não haverá cobranças futuras</strong>.
                    @if($apxSub->expires_at && $apxSub->expires_at->isFuture())
                        Seu acesso atual continua até <strong>{{ $apxSub->expires_at->format('d/m/Y') }}</strong>.
                    @endif
                @else
                    Seu acesso continua até <strong>{{ $apxSub->expires_at ? $apxSub->expires_at->format('d/m/Y') : 'o fim do período' }}</strong>.
                    Depois dessa data o sistema é bloqueado e <strong style="color:#e11d48;">não haverá cobranças futuras</strong>.
                @endif
            </p>
            <div style="margin-top:22px;display:flex;gap:10px;justify-content:flex-end;">
                <button type="button" onclick="document.getElementById('modal-cancel-sub').classList.add('hidden')" class="apx-btn-soft">Voltar</button>
                <form method="POST" action="{{ route('subscription.cancel') }}">
                    @csrf
                    <button type="submit" class="apx-btn-danger">Confirmar cancelamento</button>
                </form>
            </div>
        </div>
    </div>
@endif
