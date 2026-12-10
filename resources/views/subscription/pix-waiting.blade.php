@extends('layouts.guest_plans')

@section('content')
<style>
    .px-qr { display: inline-block; padding: 14px; border-radius: 18px; background: #fff; border: 1px solid var(--ck-line); box-shadow: 0 12px 30px -16px rgba(16,12,40,.3); margin: 24px 0 20px; }
    .px-qr img { width: 200px; height: 200px; display: block; }
    .px-copy { display: flex; gap: 8px; margin-top: 6px; }
    .px-copy input { flex: 1; min-width: 0; height: 46px; border-radius: 12px; border: 1.5px solid #e2e2ea; background: var(--ck-soft); padding: 0 12px; font-family: inherit; font-size: 12.5px; color: #3b3a4c; }
    .px-copy .ck-btn { width: auto; padding: 0 18px; height: 46px; font-size: 14px; border-radius: 12px; }
    .px-lbl { display: block; text-align: left; font-size: 11.5px; font-weight: 800; letter-spacing: .08em; text-transform: uppercase; color: var(--ck-muted); }
    .px-timer { margin-top: 18px; padding: 12px; border-radius: 14px; background: var(--ck-soft); border: 1px solid var(--ck-line); }
    .px-timer small { font-size: 12px; font-weight: 600; color: var(--ck-muted); }
    .px-timer b { display: block; font-size: 22px; font-weight: 900; letter-spacing: -.01em; margin-top: 2px; font-variant-numeric: tabular-nums; }
    .px-status { display: flex; align-items: center; justify-content: center; gap: 8px; margin: 18px 0 20px; font-size: 14px; font-weight: 700; }
    .px-status.wait { color: #b45309; } .px-status.ok { color: #15803d; }
    .px-status svg { width: 20px; height: 20px; }
</style>

<div class="ck-narrow" x-data="pixPolling()">
    <div class="ck-card ck-center">
        <div class="ck-icon-circle gradc">
            <svg viewBox="0 0 24 24" fill="currentColor"><path d="M17.3 13.35L13.35 17.3a1.5 1.5 0 01-2.7 0L6.7 13.35a1.5 1.5 0 010-2.7L10.65 6.7a1.5 1.5 0 012.7 0l3.95 3.95a1.5 1.5 0 010 2.7z"/></svg>
        </div>
        <h1>Pague com Pix</h1>
        <p class="lead">Escaneie o QR Code no app do seu banco ou copie o código.</p>

        @if($transaction->pix_qr_code_base64)
            <div class="px-qr"><img src="data:image/png;base64,{{ $transaction->pix_qr_code_base64 }}" alt="QR Code Pix"></div>
        @endif

        @if($transaction->pix_qr_code)
            <label class="px-lbl" for="pix-code">Pix copia e cola</label>
            <div class="px-copy">
                <input type="text" value="{{ $transaction->pix_qr_code }}" readonly id="pix-code">
                <button type="button" class="ck-btn" @click="copyCode()"><span x-text="copied ? 'Copiado!' : 'Copiar'"></span></button>
            </div>
        @endif

        <div class="px-timer">
            <small>Este código expira em</small>
            <b x-text="countdown"></b>
        </div>

        <template x-if="status === 'pending'">
            <div class="px-status wait">
                <svg class="animate-spin" fill="none" viewBox="0 0 24 24"><circle style="opacity:.25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path style="opacity:.75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"></path></svg>
                Aguardando o pagamento...
            </div>
        </template>
        <template x-if="status === 'approved'">
            <div class="px-status ok">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                Pagamento aprovado! Entrando...
            </div>
        </template>

        <a href="{{ route('plans.index') }}" class="ck-link">Voltar aos planos</a>
    </div>
</div>

<script>
function pixPolling() {
    return {
        status: 'pending',
        copied: false,
        countdown: '--:--',
        expiresAt: new Date('{{ optional($transaction->pix_expires_at)->toIso8601String() ?? now()->addMinutes(10)->toIso8601String() }}'),
        interval: null,
        countdownInterval: null,

        init() {
            this.startPolling();
            this.startCountdown();
        },

        startPolling() {
            this.interval = setInterval(async () => {
                try {
                    const res = await fetch('{{ route("subscription.status", $transaction->mp_external_reference) }}');
                    const data = await res.json();
                    this.status = data.status;
                    if (data.is_approved) {
                        clearInterval(this.interval);
                        setTimeout(() => {
                            window.location.href = '{{ route("personal.dashboard") }}';
                        }, 2000);
                    }
                } catch (e) {}
            }, 5000);
        },

        startCountdown() {
            this.countdownInterval = setInterval(() => {
                const diff = this.expiresAt - new Date();
                if (diff <= 0) {
                    this.countdown = 'Expirado';
                    clearInterval(this.countdownInterval);
                    clearInterval(this.interval);
                    return;
                }
                const m = Math.floor(diff / 60000);
                const s = Math.floor((diff % 60000) / 1000);
                this.countdown = `${m.toString().padStart(2,'0')}:${s.toString().padStart(2,'0')}`;
            }, 1000);
        },

        copyCode() {
            navigator.clipboard.writeText(document.getElementById('pix-code').value);
            this.copied = true;
            setTimeout(() => this.copied = false, 2000);
        },

        destroy() {
            clearInterval(this.interval);
            clearInterval(this.countdownInterval);
        }
    };
}
</script>
@endsection