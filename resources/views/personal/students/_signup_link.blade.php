{{-- Link de cadastro: o aluno preenche os dados, endereço e plano e já paga (Apex Pay) ou combina direto --}}
@php
    $signupLink = \App\Http\Controllers\StudentSignupController::linkFor(auth()->user());
    $signupApexPay = \App\Support\CardSubscriptions::visibleTo(auth()->user()) && app(\App\Services\ApexPay\PaymentGateway::class)->accepts(auth()->id());
    $signupMsg = 'Oi! Faça seu cadastro no meu app de treinos por este link: ' . $signupLink;
@endphp
<div x-data="{ open: {{ session('signup_link_open') ? 'true' : 'false' }}, copied: false, copy() { navigator.clipboard.writeText(@js($signupLink)); this.copied = true; setTimeout(() => this.copied = false, 2000) } }" style="display:inline-block;">
    <button type="button" class="apx-btn apx-btn-line" @click="open = true">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.828 10.172a4 4 0 00-5.656 0l-4 4a4 4 0 105.656 5.656l1.102-1.101m-.758-4.899a4 4 0 005.656 0l4-4a4 4 0 00-5.656-5.656l-1.1 1.1"/></svg>
        Link de cadastro
    </button>

    <template x-teleport="body">
        <div x-show="open" x-cloak @keydown.escape.window="open = false" style="position:fixed;inset:0;z-index:200;background:rgba(11,11,18,.45);overflow-y:auto;">
          <div style="min-height:100%;display:flex;align-items:center;justify-content:center;padding:16px;">
            <div @click.outside="open = false" class="apx-light" style="color:#0b0b12;background:#fff;border-radius:20px;max-width:520px;width:100%;padding:24px;box-shadow:0 30px 60px -20px rgba(16,12,40,.35);">
                <div style="display:flex;justify-content:space-between;align-items:flex-start;gap:12px;">
                    <div>
                        <h3 style="font-size:19px;font-weight:800;color:#0b0b12;">Link de cadastro do aluno</h3>
                        <p style="font-size:13px;color:#6b6b80;margin-top:4px;">Mande este link para o aluno. Ele preenche os dados, o endereço, escolhe o plano e já paga pelo Apex Pay ou escolhe pagar direto a você.</p>
                    </div>
                    <button type="button" @click="open = false" aria-label="Fechar" style="color:#9a9aae;font-size:22px;line-height:1;">&times;</button>
                </div>

                <div style="margin-top:16px;display:flex;gap:8px;">
                    <input type="text" readonly value="{{ $signupLink }}" class="apx-input" style="flex:1;font-size:13px;" @focus="$el.select()">
                    <button type="button" class="apx-btn apx-btn-primary" @click="copy()" x-text="copied ? 'Copiado!' : 'Copiar'" style="white-space:nowrap;"></button>
                </div>

                <a href="https://wa.me/?text={{ rawurlencode($signupMsg) }}" target="_blank" rel="noopener" class="apx-btn apx-btn-line" style="margin-top:10px;width:100%;justify-content:center;">
                    <svg viewBox="0 0 24 24" fill="currentColor"><path d="M17.5 14.4c-.3-.1-1.7-.8-2-.9-.3-.1-.5-.1-.7.1-.2.3-.8.9-.9 1.1-.2.2-.3.2-.6.1-.3-.1-1.2-.5-2.3-1.4-.9-.8-1.4-1.7-1.6-2-.2-.3 0-.5.1-.6l.4-.5c.1-.2.2-.3.3-.5.1-.2 0-.4 0-.5l-.9-2.2c-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.4s1 2.8 1.2 3c.1.2 2 3.1 4.9 4.3 2.4 1 2.9.8 3.4.7.5-.1 1.7-.7 2-1.4.2-.7.2-1.2.2-1.4-.1-.1-.3-.2-.6-.3zM12 2a10 10 0 00-8.6 15.1L2 22l5-1.3A10 10 0 1012 2z"/></svg>
                    Enviar pelo WhatsApp
                </a>

                <ul style="margin-top:16px;font-size:12.5px;color:#4b4b60;display:grid;gap:6px;">
                    <li>• Aparecem para o aluno os seus planos <strong>ativos</strong> (Financeiro &gt; Planos).</li>
                    @if($signupApexPay)
                    <li>• Quem pagar pelo Apex Pay (cartão ou Pix) já entra com a mensalidade paga. Quem escolher pagar direto fica com a 1ª mensalidade em aberto até você dar a baixa.</li>
                    @else
                    <li>• Seu Apex Pay ainda não está ativo, então o aluno só vê a opção de pagar direto a você (a 1ª mensalidade fica em aberto até você dar a baixa). Ative em Apex Pay &gt; Conta para ele pagar no cartão ou Pix.</li>
                    @endif
                    <li>• O mesmo link serve para todos os alunos.</li>
                </ul>

                <form method="POST" action="{{ route('personal.students.signup-link.regenerate') }}" style="margin-top:14px;border-top:1px solid #eeedf5;padding-top:12px;"
                      onsubmit="return confirm('Gerar um link novo? O link atual para de funcionar.')">
                    @csrf
                    <button type="submit" style="font-size:12.5px;color:#7c3aed;font-weight:600;">Gerar link novo (o atual para de funcionar)</button>
                </form>
            </div>
        </div>
          </div>
    </template>
</div>
