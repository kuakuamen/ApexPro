{{-- Lembrete das mensalidades no WhatsApp do personal (liga/desliga + chave Pix). --}}
@php
    $me = auth()->user();
    $hasPhone = \App\Support\BrazilPhone::whatsapp($me->phone) !== null;
    $exemplo = \App\Support\BillingDigest::studentText($me, new \App\Models\User(['name' => 'Ana Paula']), 250, now()->startOfDay(), 0);
@endphp
<style>
    .br { display: grid; grid-template-columns: minmax(0, 1.1fr) minmax(0, 1fr); gap: 22px; align-items: start; }
    .br h2 { font-size: 16px; font-weight: 800; color: #0b0b12; display: flex; align-items: center; gap: 8px; }
    .br p.d { margin-top: 6px; font-size: 13.5px; color: #55556a; line-height: 1.55; }
    .br-sw { display: inline-flex; align-items: center; gap: 10px; margin-top: 14px; font-size: 14px; font-weight: 700; color: #0b0b12; cursor: pointer; }
    .br-sw input { position: absolute; opacity: 0; pointer-events: none; }
    .br-sw .t { width: 42px; height: 24px; border-radius: 99px; background: #d9d9e3; position: relative; transition: background .15s; flex-shrink: 0; }
    .br-sw .t::after { content: ''; position: absolute; top: 3px; left: 3px; width: 18px; height: 18px; border-radius: 50%; background: #fff; box-shadow: 0 1px 3px rgba(0,0,0,.2); transition: transform .15s; }
    .br-sw input:checked + .t { background: #22c55e; }
    .br-sw input:checked + .t::after { transform: translateX(18px); }
    .br-row { display: flex; gap: 8px; margin-top: 12px; flex-wrap: wrap; }
    .br-row .apx-input { flex: 1; min-width: 200px; }
    .br-prev { background: #e7fbe9; border-radius: 12px 12px 12px 3px; padding: 12px 14px; font-size: 13px; color: #1f2d1f; white-space: pre-line; line-height: 1.5; box-shadow: 0 1px 1px rgba(0,0,0,.06); }
    .br-prev-l { font-size: 11.5px; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; color: #8a8aa0; margin-bottom: 6px; }
    .br-warn { margin-top: 10px; font-size: 12.5px; color: #b45309; }
    @media (max-width: 860px) { .br { grid-template-columns: 1fr; } }
</style>
<div class="fin-card" style="margin-bottom:14px">
    <form method="POST" action="{{ route('personal.financial.billing-settings') }}" class="br">
        @csrf
        <div>
            <h2>💬 Lembrete das mensalidades no seu WhatsApp</h2>
            <p class="d">
                No <b>dia do vencimento</b> de cada aluno, a partir das 8h, o Apex te avisa no WhatsApp. Junto vem um link que abre
                a conversa com o aluno e a mensagem já escrita. Você confere e envia do seu número. Nos dias sem vencimento,
                você não recebe nada. O Apex nunca fala direto com o aluno.
            </p>
            <label class="br-sw">
                <input type="hidden" name="billing_digest" value="0">
                <input type="checkbox" name="billing_digest" value="1" @checked($me->billing_digest ?? true)>
                <span class="t"></span>
                Avisar no dia do vencimento
            </label>
            <div class="br-row">
                <input type="text" name="pix_key" class="apx-input" maxlength="140" value="{{ old('pix_key', $me->pix_key) }}" placeholder="Sua chave Pix (CPF, e-mail, celular ou aleatória)" aria-label="Chave Pix">
                <button type="submit" class="apx-btn apx-btn-primary">Salvar</button>
            </div>
            <p class="d" style="margin-top:8px;font-size:12.5px;">A chave Pix também aparece para o aluno no app, no botão <b>Pagar agora</b>.</p>
            @unless($hasPhone)
                <p class="br-warn">Cadastre seu celular no perfil para receber o lembrete no WhatsApp.</p>
            @endunless
        </div>
        <div>
            <div class="br-prev-l">Exemplo da mensagem pronta para o aluno</div>
            <div class="br-prev">{{ $exemplo }}</div>
        </div>
    </form>
</div>
@php $blockOpt = ! ($me->block_students ?? true) ? 'never' : (string) (int) ($me->block_after_days ?? 0); @endphp
<div class="fin-card" style="margin-bottom:14px">
    <form method="POST" action="{{ route('personal.financial.block-settings') }}" class="br">
        @csrf
        <div>
            <h2>🔒 Treino e dieta de quem não pagou</h2>
            <p class="d">
                O aluno vê no app quando a mensalidade está perto de vencer e paga pelo botão <b>Pagar agora</b>, com a sua chave Pix.
                Se não pagar, o <b>treino e a dieta ficam travados</b> (evolução e perfil continuam abertos) até você dar baixa no pagamento.
                Assim você quase não precisa cobrar ninguém.
            </p>
            <div class="br-row">
                <select name="block" class="apx-input" aria-label="Quando travar o treino e a dieta">
                    <option value="0" @selected($blockOpt === '0')>Travar no dia seguinte ao vencimento</option>
                    <option value="1" @selected($blockOpt === '1')>Dar 1 dia de tolerância</option>
                    <option value="2" @selected($blockOpt === '2')>Dar 2 dias de tolerância</option>
                    <option value="3" @selected($blockOpt === '3')>Dar 3 dias de tolerância</option>
                    <option value="5" @selected($blockOpt === '5')>Dar 5 dias de tolerância</option>
                    <option value="never" @selected($blockOpt === 'never')>Nunca travar</option>
                </select>
                <button type="submit" class="apx-btn apx-btn-primary">Salvar</button>
            </div>
            <p class="d" style="font-size:12.5px;">Para um aluno de confiança, marque <b>Nunca travar este aluno</b> no plano dele (Meus alunos › plano do aluno).</p>
        </div>
        <div>
            <div class="br-prev-l">O que o aluno vê no app</div>
            <div class="br-prev" style="background:#f5f3ff;color:#2e1065;border-radius:12px;">⏰ <b>Sua mensalidade vence dia 15</b>
Pague até lá para seu treino e sua dieta continuarem liberados 💪   [Pagar agora]

🔒 <b>Seu treino está esperando por você</b>
Renove para liberar o treino e a dieta.   [Pagar agora]</div>
        </div>
    </form>
</div>