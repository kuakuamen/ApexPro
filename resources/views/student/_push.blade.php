{{-- Cartão "Receber avisos do seu personal": liga a notificação neste celular (mensagens programadas). Começa escondido; o script decide. --}}
@php $pushKey = \App\Services\WebPush::publicKey(); @endphp
@if($pushKey)
<div id="st-push" class="st-card" style="display:none;border-color:rgba(124,58,237,.25);background:linear-gradient(180deg,#faf7ff,#fff);">
    <div style="display:flex;gap:12px;align-items:flex-start;">
        <div style="font-size:24px;line-height:1;">🔔</div>
        <div style="flex:1;min-width:0;">
            <div style="font-weight:700;font-size:15px;">Receber avisos do seu personal</div>
            <div data-push="text" style="font-size:13px;color:var(--st-mut);margin-top:3px;line-height:1.45;">
                Seu personal pode te mandar recados por aqui. Ative para receber no celular.
            </div>
            <div data-push="ios" style="display:none;font-size:13px;color:var(--st-mut);margin-top:6px;line-height:1.5;">
                No iPhone: toque em <b>Compartilhar</b> <span aria-hidden="true">⬆️</span> no Safari, depois em
                <b>Adicionar à Tela de Início</b>. Abra o app pelo ícone novo e ative aqui.
            </div>
            <div style="display:flex;gap:8px;margin-top:10px;flex-wrap:wrap;">
                <button type="button" data-push="on" class="st-btn st-btn-v st-btn-sm">Ativar avisos</button>
                <button type="button" data-push="later" class="st-btn st-btn-line st-btn-sm">Agora não</button>
            </div>
        </div>
    </div>
</div>
<script>
(() => {
    const box = document.getElementById('st-push');
    if (!box) return;
    const KEY = @json($pushKey);
    const SUB_URL = @json(route('student.push.subscribe'));
    const CSRF = document.querySelector('meta[name="csrf-token"]')?.content || @json(csrf_token());
    const LATER = 'apx-push-later';
    const $ = (n) => box.querySelector('[data-push="' + n + '"]');

    const isIOS = /iphone|ipad|ipod/i.test(navigator.userAgent) || (navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1);
    const standalone = window.matchMedia('(display-mode: standalone)').matches || navigator.standalone === true;
    const supported = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;

    const toKey = (b64) => {
        const pad = '='.repeat((4 - b64.length % 4) % 4);
        const raw = atob((b64 + pad).replace(/-/g, '+').replace(/_/g, '/'));
        return Uint8Array.from(raw, (c) => c.charCodeAt(0));
    };
    const save = (sub) => fetch(SUB_URL, {
        method: 'POST', credentials: 'same-origin',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': CSRF },
        body: JSON.stringify(sub.toJSON()),
    });
    const snoozed = () => Number(localStorage.getItem(LATER) || 0) > Date.now();

    async function init() {
        if (!supported) {
            // iPhone fora da tela de início: o Safari só libera notificação no app adicionado
            if (isIOS && !standalone && !snoozed()) {
                $('on').style.display = 'none';
                $('ios').style.display = '';
                box.style.display = '';
            }
            return;
        }
        if (Notification.permission === 'denied') return;
        const reg = await navigator.serviceWorker.ready;
        const sub = await reg.pushManager.getSubscription();
        if (sub && Notification.permission === 'granted') {
            save(sub).catch(() => {}); // mantém o servidor em dia (troca de chave, outro aluno no mesmo celular)
            return;
        }
        if (snoozed()) return;
        if (isIOS && !standalone) {
            $('on').style.display = 'none';
            $('ios').style.display = '';
        }
        box.style.display = '';
    }

    $('later').addEventListener('click', () => {
        localStorage.setItem(LATER, String(Date.now() + 7 * 864e5));
        box.style.display = 'none';
    });

    $('on').addEventListener('click', async () => {
        const btn = $('on');
        btn.disabled = true;
        btn.textContent = 'Ativando...';
        try {
            const perm = await Notification.requestPermission();
            if (perm !== 'granted') {
                $('text').textContent = 'As notificações ficaram bloqueadas. Para ativar depois, libere nas configurações do navegador.';
                btn.style.display = 'none';
                return;
            }
            const reg = await navigator.serviceWorker.ready;
            const sub = (await reg.pushManager.getSubscription())
                || await reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: toKey(KEY) });
            const res = await save(sub);
            if (!res.ok) throw new Error('save');
            $('text').textContent = 'Pronto! Os avisos do seu personal vão chegar neste celular. 🎉';
            btn.style.display = 'none';
            $('later').style.display = 'none';
            setTimeout(() => { box.style.display = 'none'; }, 4000);
        } catch (e) {
            $('text').textContent = 'Não deu para ativar agora. Tente de novo em instantes.';
            btn.disabled = false;
            btn.textContent = 'Tentar de novo';
        }
    });

    init().catch(() => {});
})();
</script>
@endif
