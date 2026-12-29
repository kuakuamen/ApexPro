{{-- Conversa com o assessor dentro do painel. Usado em personal/assessor.blade.php --}}
<style>
    .ac { display: flex; flex-direction: column; border-radius: 18px; background: #fff; border: 1px solid #e9e5ff; box-shadow: 0 10px 30px rgba(124, 58, 237, .08); overflow: hidden; }
    .ac-head { display: flex; align-items: center; justify-content: space-between; gap: 12px; padding: 12px 16px; border-bottom: 1px solid #f0eef8; background: linear-gradient(135deg, rgba(34,211,238,.06), rgba(168,85,247,.08)); }
    .ac-head-l { display: flex; align-items: center; gap: 12px; }
    .ac-ava { width: 36px; height: 36px; border-radius: 11px; display: flex; align-items: center; justify-content: center; color: #fff; background: var(--apx-grad, linear-gradient(135deg,#22d3ee,#a855f7)); flex-shrink: 0; }
    .ac-title { font-size: 15px; font-weight: 800; color: #0b0b12; }
    .ac-sub { font-size: 12.5px; color: #6b6b80; }
    .ac-reset { font-size: 12px; font-weight: 600; color: #6b6b80; background: #fff; border: 1px solid #e4e4ee; border-radius: 9px; padding: 5px 9px; cursor: pointer; }
    .ac-reset:hover { color: #0b0b12; border-color: #cfcfe0; }
    .ac-list { display: flex; flex-direction: column; gap: 10px; padding: 16px; max-height: 460px; overflow-y: auto; background: #fafafe; border-bottom: 1px solid #f0eef8; }
    .ac-reset.is-empty { display: none; }
    /* Conversa vazia: só um convite no centro; some quando a primeira mensagem entra. */
    .ac-list.is-empty { min-height: 220px; align-items: center; justify-content: center; }
    .ac-empty { display: none; text-align: center; padding: 10px 16px; }
    .ac-list.is-empty .ac-empty { display: block; }
    .ac-empty-t { font-size: 22px; font-weight: 800; letter-spacing: -.01em; background: var(--apx-grad, linear-gradient(135deg,#22d3ee,#a855f7)); -webkit-background-clip: text; background-clip: text; color: transparent; }
    .ac-empty-s { margin-top: 6px; font-size: 13.5px; color: #8a8aa0; line-height: 1.5; }
    @media (max-width: 640px) { .ac-list { max-height: 340px; padding: 10px; } .ac-list.is-empty { min-height: 160px; } .ac-empty-t { font-size: 19px; } }
    .ac-msg { max-width: 82%; font-size: 14px; line-height: 1.55; padding: 10px 13px; border-radius: 14px; white-space: pre-wrap; word-wrap: break-word; }
    .ac-msg.user { align-self: flex-end; background: #0b0b12; color: #fff; border-bottom-right-radius: 4px; }
    .ac-msg.assistant { align-self: flex-start; background: #fff; color: #1f1f2e; border: 1px solid #ececf3; border-bottom-left-radius: 4px; }
    .ac-msg.assistant a { color: #7c3aed; text-decoration: underline; }
    .ac-photos { display: block; margin-top: 6px; font-size: 12px; opacity: .8; }
    .ac-thumbs { display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px; }
    .ac-thumbs img { width: 64px; height: 64px; object-fit: cover; border-radius: 8px; }
    .ac-sys { align-self: center; font-size: 12px; color: #6b6b80; background: #f1f1f7; border-radius: 999px; padding: 4px 11px; }
    .ac-card { align-self: flex-start; display: flex; flex-wrap: wrap; align-items: center; gap: 10px; max-width: 82%; padding: 12px 14px; border-radius: 14px; background: #fff; border: 1px solid #e4dcff; box-shadow: 0 4px 14px rgba(124,58,237,.07); }
    .ac-card p { font-size: 13.5px; font-weight: 600; color: #0b0b12; flex: 1 1 200px; white-space: pre-wrap; }
    .ac-card .ac-btns { display: flex; gap: 8px; }
    .ac-btn { font-size: 13px; font-weight: 700; border-radius: 10px; padding: 8px 14px; cursor: pointer; border: 1px solid transparent; }
    .ac-btn.ok { color: #fff; background: var(--apx-grad, linear-gradient(135deg,#22d3ee,#a855f7)); }
    .ac-btn.no { color: #55556a; background: #fff; border-color: #e4e4ee; }
    .ac-btn[disabled] { opacity: .5; cursor: default; }
    .ac-card.done { opacity: .6; }
    .ac-file { display: inline-flex; align-items: center; gap: 8px; font-size: 13.5px; font-weight: 700; color: #7c3aed; text-decoration: none; }
    .ac-typing { align-self: flex-start; font-size: 13px; color: #6b6b80; background: #fff; border: 1px solid #ececf3; border-radius: 14px; padding: 10px 13px; }
    .ac-typing i { display: inline-block; width: 6px; height: 6px; margin-right: 3px; border-radius: 50%; background: #a855f7; animation: acDot 1s infinite ease-in-out; }
    .ac-typing i:nth-child(2) { animation-delay: .15s; } .ac-typing i:nth-child(3) { animation-delay: .3s; margin-right: 8px; }
    @keyframes acDot { 0%, 80%, 100% { opacity: .25; } 40% { opacity: 1; } }
    .ac-compose { padding: 14px 16px; display: flex; flex-direction: column; gap: 8px; }
    .ac-pending-photos { display: flex; flex-wrap: wrap; gap: 8px; }
    .ac-pending-photos span { position: relative; }
    .ac-pending-photos img { width: 56px; height: 56px; object-fit: cover; border-radius: 10px; border: 1px solid #ececf3; }
    .ac-pending-photos button { position: absolute; top: -6px; right: -6px; width: 20px; height: 20px; border-radius: 50%; border: 0; background: #0b0b12; color: #fff; font-size: 12px; line-height: 20px; cursor: pointer; }
    .ac-row { display: flex; align-items: flex-end; gap: 8px; }
    .ac-input { flex: 1; resize: none; min-height: 88px; max-height: 220px; font-size: 14.5px; line-height: 1.5; padding: 12px 14px; border-radius: 12px; border: 1px solid #e4e4ee; outline: none; font-family: inherit; color: #0b0b12; background: #fff; }
    .ac-input:focus { border-color: #a78bfa; box-shadow: 0 0 0 3px rgba(167,139,250,.18); }
    .ac-icon { width: 44px; height: 44px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; border-radius: 12px; border: 1px solid #e4e4ee; background: #fff; color: #55556a; cursor: pointer; }
    .ac-icon:hover { color: #0b0b12; border-color: #cfcfe0; }
    .ac-icon svg { width: 20px; height: 20px; }
    .ac-icon.rec { color: #fff; background: #ef4444; border-color: #ef4444; animation: acPulse 1.4s infinite; }
    @keyframes acPulse { 0% { box-shadow: 0 0 0 0 rgba(239,68,68,.45); } 70% { box-shadow: 0 0 0 10px rgba(239,68,68,0); } 100% { box-shadow: 0 0 0 0 rgba(239,68,68,0); } }
    .ac-send { color: #fff; border: 0; background: var(--apx-grad, linear-gradient(135deg,#22d3ee,#a855f7)); }
    .ac-send:hover { color: #fff; }
    .ac-send[disabled], .ac-icon[disabled] { opacity: .5; cursor: default; }
    .ac-hint { font-size: 11.5px; color: #8a8aa0; }
    .ac-hint:empty { display: none; }
    .ac-hint b { color: #ef4444; }
</style>

<div class="ac" id="assessor-chat"
     data-send="{{ route('personal.assessor.send') }}"
     data-confirm="{{ url('personal/meu-assessor/confirmar') }}"
     data-cancel="{{ url('personal/meu-assessor/cancelar') }}"
     data-reset="{{ route('personal.assessor.reset') }}"
     data-file="{{ url('personal/meu-assessor/arquivo') }}"
     data-csrf="{{ csrf_token() }}">
    <div class="ac-head">
        <div class="ac-head-l">
            <span class="ac-ava"><svg width="22" height="22" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 10h.01M12 10h.01M16 10h.01M9 16H5a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v8a2 2 0 01-2 2h-5l-5 5v-5z"/></svg></span>
            <div>
                <p class="ac-title">Converse com seu assessor</p>
                <p class="ac-sub">Escreva, fale ou mande fotos · {{ $ai['remaining'] }} análises de IA hoje</p>
            </div>
        </div>
        <button type="button" class="ac-reset is-empty" id="ac-reset" title="Apaga esta conversa e começa outra">Nova conversa</button>
    </div>

    <div class="ac-list is-empty" id="ac-list" aria-live="polite">
        <div class="ac-empty" id="ac-empty">
            <p class="ac-empty-t">Peça algo pro Apex</p>
            <p class="ac-empty-s">Monte treinos, dietas, avaliações, agenda e financeiro só pedindo.</p>
        </div>
    </div>

    <form class="ac-compose" id="ac-form" autocomplete="off">
        <div class="ac-pending-photos" id="ac-photos"></div>
        <div class="ac-row">
            <input type="file" id="ac-file" accept="image/*" multiple hidden>
            <button type="button" class="ac-icon" id="ac-attach" title="Anexar fotos">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.172 7l-6.586 6.586a2 2 0 102.828 2.828l6.414-6.586a4 4 0 00-5.656-5.656l-6.415 6.585a6 6 0 108.486 8.486L20.5 13"/></svg>
            </button>
            <textarea class="ac-input" id="ac-input" rows="3" maxlength="8000" placeholder="Ex.: monta um treino 3x na semana pra Fabiola, foco em glúteo, sem impacto no joelho"></textarea>
            <button type="button" class="ac-icon" id="ac-mic" title="Falar (o texto aparece enquanto você fala)">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11a7 7 0 01-7 7m0 0a7 7 0 01-7-7m7 7v4m0 0H8m4 0h4m-4-8a3 3 0 01-3-3V5a3 3 0 116 0v6a3 3 0 01-3 3z"/></svg>
            </button>
            <button type="submit" class="ac-icon ac-send" id="ac-send" title="Enviar">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 12h14M12 5l7 7-7 7"/></svg>
            </button>
        </div>
        <p class="ac-hint" id="ac-hint"></p>
    </form>
</div>

<script>
(() => {
    const root = document.getElementById('assessor-chat');
    if (!root) return;
    const $ = (id) => document.getElementById(id);
    const list = $('ac-list'), resetBtn = $('ac-reset'), input = $('ac-input'), form = $('ac-form');
    const sendBtn = $('ac-send'), micBtn = $('ac-mic'), attachBtn = $('ac-attach'), fileInput = $('ac-file');
    const photosBox = $('ac-photos'), hint = $('ac-hint');
    const csrf = root.dataset.csrf;
    const initial = @json($transcript);
    const pendingIds = new Set(@json($pending));
    let photos = [];
    let busy = false;

    // ---------- Mensagens ----------
    const esc = (s) => String(s ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
    function format(text) {
        let h = esc(text);
        h = h.replace(/\*\*([^*\n]+)\*\*/g, '<b>$1</b>');
        h = h.replace(/(^|\n)[ \t]*[-*] /g, '$1• ');
        h = h.replace(/(https:\/\/[^\s<]+[^\s<.,;:!?)])/g, '<a href="$1" target="_blank" rel="noopener">$1</a>');
        return h;
    }
    function scroll() { list.scrollTop = list.scrollHeight; }
    function add(el) { list.classList.remove('is-empty'); resetBtn.classList.remove('is-empty'); list.appendChild(el); scroll(); return el; }

    function render(m, live = false) {
        if (m.resolved) {
            const card = list.querySelector(`[data-pending="${m.resolved}"]`);
            if (card) { card.classList.add('done'); card.querySelectorAll('button').forEach((b) => b.disabled = true); }
        }
        if (m.role === 'user') {
            const el = document.createElement('div');
            el.className = 'ac-msg user';
            el.textContent = m.text || '';
            if (m.thumbs && m.thumbs.length) {
                const t = document.createElement('div'); t.className = 'ac-thumbs';
                m.thumbs.forEach((src) => { const i = document.createElement('img'); i.src = src; i.alt = 'foto'; t.appendChild(i); });
                el.appendChild(t);
            } else if (m.photos) {
                const p = document.createElement('span'); p.className = 'ac-photos';
                p.textContent = '📷 ' + m.photos + (m.photos > 1 ? ' fotos' : ' foto');
                el.appendChild(p);
            }
            return add(el);
        }
        if (m.role === 'assistant') {
            const el = document.createElement('div');
            el.className = 'ac-msg assistant';
            el.innerHTML = format(m.text);
            return add(el);
        }
        if (m.role === 'system') {
            const el = document.createElement('div');
            el.className = 'ac-sys';
            el.textContent = m.text;
            return add(el);
        }
        if (m.role === 'card' && m.type === 'pending') {
            const el = document.createElement('div');
            el.className = 'ac-card';
            el.dataset.pending = m.id;
            el.innerHTML = '<p></p><div class="ac-btns"><button type="button" class="ac-btn no">Cancelar</button><button type="button" class="ac-btn ok">Confirmar</button></div>';
            el.querySelector('p').textContent = m.label;
            const active = live || pendingIds.has(m.id);
            if (!active) { el.classList.add('done'); el.querySelectorAll('button').forEach((b) => b.disabled = true); }
            el.querySelector('.ok').addEventListener('click', () => decide(m.id, true, el));
            el.querySelector('.no').addEventListener('click', () => decide(m.id, false, el));
            return add(el);
        }
        if (m.role === 'card' && m.type === 'file') {
            const el = document.createElement('div');
            el.className = 'ac-card';
            const a = document.createElement('a');
            a.className = 'ac-file';
            a.href = root.dataset.file + '/' + encodeURIComponent(m.id);
            a.target = '_blank';
            a.rel = 'noopener';
            a.textContent = '📄 Baixar ' + (m.name || 'arquivo');
            el.appendChild(a);
            return add(el);
        }
    }

    initial.forEach((m) => render(m));

    let typing = null;
    function setBusy(on, slow) {
        busy = on;
        sendBtn.disabled = on;
        if (on) {
            typing = document.createElement('div');
            typing.className = 'ac-typing';
            typing.innerHTML = '<i></i><i></i><i></i>';
            typing.appendChild(document.createTextNode(slow ? 'Trabalhando… quando usa a IA leva até 1 minuto' : 'Pensando…'));
            add(typing);
        } else if (typing) { typing.remove(); typing = null; }
    }

    async function post(url, body) {
        const res = await fetch(url, { method: 'POST', headers: { 'X-CSRF-TOKEN': csrf, 'Accept': 'application/json' }, body });
        const data = await res.json().catch(() => ({}));
        if (res.status === 419) throw new Error('Sua sessão expirou. Recarregue a página.');
        if (!res.ok) throw new Error(data.message || 'Não consegui falar com o assessor agora. Tente de novo.');
        return data;
    }

    async function send() {
        if (busy) return;
        stopMic();
        const text = input.value.trim();
        if (!text && !photos.length) return;
        const fd = new FormData();
        fd.append('message', text);
        photos.forEach((p) => fd.append('photos[]', p.file));
        const thumbs = photos.map((p) => p.url);

        render({ role: 'user', text, thumbs });
        input.value = ''; autosize();
        photos = []; drawPhotos();
        setBusy(true, true);
        try {
            const data = await post(root.dataset.send, fd);
            setBusy(false);
            (data.messages || []).filter((m) => m.role !== 'user').forEach((m) => {
                if (m.role === 'card' && m.type === 'pending') pendingIds.add(m.id);
                render(m, true);
            });
        } catch (e) {
            setBusy(false);
            render({ role: 'system', text: e.message });
        }
    }

    async function decide(id, ok, card) {
        if (busy) return;
        card.querySelectorAll('button').forEach((b) => b.disabled = true);
        setBusy(true, ok);
        try {
            const data = await post(root.dataset[ok ? 'confirm' : 'cancel'] + '/' + encodeURIComponent(id), new FormData());
            setBusy(false);
            pendingIds.delete(id);
            card.classList.add('done');
            (data.messages || []).forEach((m) => render(m, true));
        } catch (e) {
            setBusy(false);
            card.querySelectorAll('button').forEach((b) => b.disabled = false);
            render({ role: 'system', text: e.message });
        }
    }

    form.addEventListener('submit', (e) => { e.preventDefault(); send(); });
    input.addEventListener('keydown', (e) => {
        if (e.key === 'Enter' && !e.shiftKey && !e.isComposing) { e.preventDefault(); send(); }
    });
    function autosize() { input.style.height = 'auto'; input.style.height = Math.max(88, Math.min(input.scrollHeight, 220)) + 'px'; }
    input.addEventListener('input', autosize);

    resetBtn.addEventListener('click', async () => {
        if (busy) return;
        try { await post(root.dataset.reset, new FormData()); } catch (e) { return render({ role: 'system', text: e.message }); }
        window.location.reload();
    });

    document.querySelectorAll('[data-ac-example]').forEach((b) => b.addEventListener('click', () => {
        input.value = b.dataset.acExample; autosize(); input.focus();
        input.setSelectionRange(input.value.length, input.value.length);
        root.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }));

    // ---------- Fotos ----------
    attachBtn.addEventListener('click', () => fileInput.click());
    fileInput.addEventListener('change', () => {
        [...fileInput.files].forEach((f) => { if (photos.length < 8) photos.push({ file: f, url: URL.createObjectURL(f) }); });
        fileInput.value = '';
        drawPhotos();
    });
    function drawPhotos() {
        photosBox.innerHTML = '';
        photos.forEach((p, i) => {
            const s = document.createElement('span');
            const img = document.createElement('img'); img.src = p.url; img.alt = 'foto';
            const x = document.createElement('button'); x.type = 'button'; x.textContent = '×'; x.title = 'Tirar';
            x.addEventListener('click', () => { photos.splice(i, 1); drawPhotos(); });
            s.append(img, x); photosBox.appendChild(s);
        });
    }

    // ---------- Áudio: o texto aparece enquanto a pessoa fala (ditado do navegador) ----------
    const SR = window.SpeechRecognition || window.webkitSpeechRecognition;
    let rec = null, listening = false, base = '', finalText = '';
    if (!SR) {
        micBtn.disabled = true;
        micBtn.title = 'Seu navegador não faz ditado. Use o Chrome ou o Edge.';
    } else {
        micBtn.addEventListener('click', () => (listening ? stopMic() : startMic()));
    }
    function startMic() {
        if (listening || busy) return;
        rec = new SR();
        rec.lang = 'pt-BR';
        rec.continuous = true;
        rec.interimResults = true;
        base = input.value ? input.value.replace(/\s*$/, ' ') : '';
        finalText = '';
        rec.onresult = (e) => {
            let interim = '';
            for (let i = e.resultIndex; i < e.results.length; i++) {
                const t = e.results[i][0].transcript;
                if (e.results[i].isFinal) finalText += t + ' '; else interim += t;
            }
            input.value = base + finalText + interim;
            autosize();
            input.scrollTop = input.scrollHeight;
        };
        rec.onerror = (e) => {
            if (e.error === 'not-allowed' || e.error === 'service-not-allowed') {
                hint.innerHTML = '<b>O navegador bloqueou o microfone.</b> Libere o microfone para este site no cadeado da barra de endereço.';
                listening = false;
            }
        };
        rec.onend = () => {
            // O Chrome para sozinho depois de um silêncio: se a pessoa não tocou para parar, continua ouvindo.
            if (listening) {
                base = input.value ? input.value.replace(/\s*$/, ' ') : '';
                finalText = '';
                try { rec.start(); return; } catch (_) {}
            }
            listening = false;
            micBtn.classList.remove('rec');
        };
        try { rec.start(); } catch (_) { return; }
        listening = true;
        micBtn.classList.add('rec');
        micBtn.title = 'Parar de ouvir';
        input.focus();
    }
    function stopMic() {
        if (!listening) return;
        listening = false;
        micBtn.classList.remove('rec');
        micBtn.title = 'Falar (o texto aparece enquanto você fala)';
        try { rec && rec.stop(); } catch (_) {}
        input.value = input.value.trim();
    }

    scroll();
})();
</script>
