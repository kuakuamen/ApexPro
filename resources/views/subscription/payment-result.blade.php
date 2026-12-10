@extends('layouts.guest_plans')

@section('content')
<div class="ck-narrow">
    <div class="ck-card ck-center">

        @if($transaction->status === 'approved')
            <div class="ck-icon-circle okc">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <h1>Tudo certo, <span class="ck-grad-text">bem-vindo ao ApexPro!</span></h1>
            <p class="lead">Sua assinatura está ativa. Já pode começar a cadastrar seus alunos.</p>
            @if(config('services.assistant.whatsapp_number'))
                <div class="ck-alert ok" style="margin-top:22px;text-align:left;flex-direction:column;gap:12px;">
                    <span><b>Seu assessor já está esperando</b>Cadastre alunos, faça avaliações e monte treinos e dietas conversando pelo WhatsApp. Ele reconhece você pelo celular informado no cadastro.</span>
                    <x-apex-whatsapp-button size="lg" />
                </div>
            @endif
            <a href="{{ route('personal.dashboard') }}" class="ck-btn" style="margin-top:22px;">
                Entrar no ApexPro
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/></svg>
            </a>

        @elseif(in_array($transaction->status, ['rejected', 'cancelled']))
            <div class="ck-icon-circle badc">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <h1>Pagamento recusado</h1>
            @if($transaction->failure_reason)
                <p class="lead">Motivo: <b style="color:#be123c;">{{ $transaction->failure_reason }}</b></p>
            @endif
            <p class="lead">Confira os dados do cartão e tente de novo.</p>
            <a href="{{ route('plans.index') }}" class="ck-btn" style="margin-top:22px;">Tentar de novo</a>

        @elseif(in_array($transaction->status, ['in_process', 'pending']))
            <div class="ck-icon-circle waitc">
                <svg class="animate-spin" fill="none" viewBox="0 0 24 24"><circle style="opacity:.25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path style="opacity:.75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
            </div>
            <h1>Confirmando o pagamento</h1>
            <p class="lead">A cobrança foi criada. O acesso é liberado assim que o pagamento for confirmado.</p>
            <p id="payment-status-note" style="margin-top:16px;font-size:13px;font-weight:600;color:#3b3a4c;">Estamos conferindo sozinhos, não precisa atualizar a página.</p>
            <p id="payment-status-meta" style="margin-top:4px;font-size:12px;color:var(--ck-muted);">Nenhuma confirmação recebida ainda.</p>
            <a href="{{ route('plans.index') }}" class="ck-link" style="display:inline-block;margin-top:22px;">Voltar aos planos</a>

        @else
            <div class="ck-icon-circle neutral">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            </div>
            <h1>Situação do pagamento: {{ $transaction->status }}</h1>
            <p class="lead">Atualize a página para ver se mudou.</p>
            <a href="{{ route('plans.index') }}" class="ck-link" style="display:inline-block;margin-top:22px;">Voltar aos planos</a>
        @endif

    </div>
</div>

@if(in_array($transaction->status, ['in_process', 'pending']))
<script>
    (() => {
        const pollUrl = @json(route('subscription.status', $transaction->mp_external_reference));
        const resultUrl = @json(route('subscription.payment-result', $transaction->mp_external_reference));
        const dashboardUrl = @json(route('personal.dashboard'));
        const noteEl = document.getElementById('payment-status-note');
        const metaEl = document.getElementById('payment-status-meta');
        const startedAt = Date.now();
        let lastStatus = @json($transaction->status);
        let timerId = null;

        const terminalStatuses = new Set(['approved', 'rejected', 'cancelled', 'refunded', 'charged_back']);

        function formatElapsed(ms) {
            const totalSeconds = Math.max(0, Math.floor(ms / 1000));
            const minutes = Math.floor(totalSeconds / 60);
            const seconds = totalSeconds % 60;
            return `${minutes}m ${seconds.toString().padStart(2, '0')}s`;
        }

        function setMeta(message) {
            if (metaEl) {
                metaEl.textContent = message;
            }
        }

        async function pollStatus() {
            try {
                const response = await fetch(pollUrl, {
                    headers: {
                        'X-Requested-With': 'XMLHttpRequest',
                        'Accept': 'application/json',
                    },
                    cache: 'no-store',
                });

                if (!response.ok) {
                    throw new Error(`HTTP ${response.status}`);
                }

                const data = await response.json();
                lastStatus = data.status || lastStatus;

                if (data.is_approved || data.status === 'approved') {
                    if (noteEl) {
                        noteEl.textContent = 'Pagamento confirmado! Entrando no ApexPro...';
                    }
                    setMeta(`Aprovado após ${formatElapsed(Date.now() - startedAt)}.`);
                    clearInterval(timerId);
                    window.location.href = dashboardUrl;
                    return;
                }

                if (terminalStatuses.has(data.status) && data.status !== 'approved') {
                    if (noteEl) {
                        noteEl.textContent = 'Resposta recebida. Atualizando a tela...';
                    }
                    setMeta(`Status final: ${data.status}.`);
                    clearInterval(timerId);
                    window.location.href = resultUrl;
                    return;
                }

                setMeta(`Conferindo há ${formatElapsed(Date.now() - startedAt)}...`);
            } catch (error) {
                setMeta('Não deu para conferir agora. Tentando de novo...');
            }
        }

        pollStatus();
        timerId = setInterval(pollStatus, 5000);

        document.addEventListener('visibilitychange', () => {
            if (document.visibilityState === 'visible') {
                pollStatus();
            }
        });
    })();
</script>
@endif
@endsection
