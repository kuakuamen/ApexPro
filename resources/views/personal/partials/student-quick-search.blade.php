{{-- Busca rápida de aluno (barra do topo, em todas as telas do personal). A lista só é buscada quando o campo é usado. --}}
<style>
    .qs-wrap { position: relative; flex: 1; min-width: 0; max-width: 560px; }
    .qs-box { display: flex; align-items: center; gap: 10px; height: 40px; padding: 0 14px; border-radius: 12px; background: #fff; border: 1px solid #e2e8f0; transition: border-color .15s, box-shadow .15s; }
    .qs-box:focus-within { border-color: #22d3ee; box-shadow: 0 0 0 4px rgba(34,211,238,.28); }
    .qs-box svg { flex: none; color: #64748b; }
    .qs-input { text-overflow: ellipsis; flex: 1; min-width: 0; height: 100%; background: transparent; border: 0; outline: 0; color: #0f172a; font-size: 15px; }
    .qs-input::placeholder { color: #64748b; text-overflow: ellipsis; }
    .qs-input::-webkit-search-cancel-button, .qs-input::-webkit-search-decoration { -webkit-appearance: none; display: none; }
    .qs-kbd { flex: none; font-size: 11px; font-weight: 700; color: #334155; background: #f1f5f9; border: 1px solid #e2e8f0; border-radius: 6px; padding: 2px 7px; }
    .qs-clear { flex: none; background: none; border: 0; color: #64748b; cursor: pointer; font-size: 18px; line-height: 1; padding: 4px; }
    .qs-drop { position: absolute; left: 0; right: 0; top: calc(100% + 8px); background: #fff; border-radius: 14px; box-shadow: 0 22px 50px rgba(17,17,34,.28); border: 1px solid #ececf3; overflow: hidden; z-index: 50; max-height: 420px; overflow-y: auto; }
    .qs-item { display: flex; align-items: center; gap: 12px; padding: 10px 14px; text-decoration: none; color: #0f172a; border-bottom: 1px solid #f2f2f7; }
    .qs-item:last-child { border-bottom: 0; }
    .qs-item.is-active, .qs-item:hover { background: #f1f5f9; }
    .qs-av { flex: none; width: 38px; height: 38px; border-radius: 50%; object-fit: cover; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 15px; color: #fff; background: linear-gradient(135deg,#22d3ee,#8b5cf6); }
    .qs-name { font-size: 14px; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; }
    .qs-name mark { background: #fde68a; color: inherit; border-radius: 3px; padding: 0 1px; }
    .qs-sub { font-size: 12px; color: #6b6b80; margin-top: 1px; }
    .qs-pill { flex: none; margin-left: auto; font-size: 11px; font-weight: 700; padding: 3px 9px; border-radius: 999px; }
    .qs-pill.ativo { background: #dcfce7; color: #15803d; }
    .qs-pill.bloqueado { background: #fef3c7; color: #b45309; }
    .qs-pill.inativo { background: #f1f1f5; color: #6b6b80; }
    .qs-empty { padding: 16px; font-size: 14px; color: #6b6b80; }
    .qs-empty a { color: #6d28d9; font-weight: 700; }
    @media (max-width: 640px) { .qs-kbd { display: none; } .qs-drop { position: fixed; left: 12px; right: 12px; top: 62px; max-height: 60vh; } .qs-box { padding: 0 11px; gap: 8px; } .qs-input { font-size: 16px; } }
</style>

<div class="qs-wrap" x-data="studentQuickSearch(@js(route('personal.students.quick-search')))" @click.outside="open = false" @keydown.window="globalKey($event)">
    <label class="qs-box">
        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z"/></svg>
        <input x-ref="input" type="search" class="qs-input" placeholder="Buscar aluno por nome ou telefone" autocomplete="off" aria-label="Buscar aluno"
               x-model="q" @input.debounce.120ms="search()" @focus="load(); if (q.trim().length >= 2) search()"
               @keydown.arrow-down.prevent="move(1)" @keydown.arrow-up.prevent="move(-1)" @keydown.enter.prevent="go()" @keydown.escape="close()">
        <button type="button" class="qs-clear" x-show="q" x-cloak @click="q = ''; results = []; open = false; $refs.input.focus()" aria-label="Limpar">&times;</button>
        <span class="qs-kbd" x-show="!q">/</span>
    </label>

    <div class="qs-drop" x-show="open" x-cloak x-transition.opacity.duration.100ms role="listbox">
        <template x-for="(s, i) in results" :key="s.id">
            <a :href="s.url" class="qs-item" :class="{ 'is-active': i === active }" @mouseenter="active = i" role="option">
                <template x-if="s.photo"><img :src="s.photo" alt="" class="qs-av"></template>
                <template x-if="!s.photo"><span class="qs-av" x-text="s.name.trim().charAt(0).toUpperCase()"></span></template>
                <div style="min-width:0;">
                    <div class="qs-name" x-html="highlight(s.name)"></div>
                    <div class="qs-sub" x-text="s.phone || 'Sem telefone'"></div>
                </div>
                <span class="qs-pill" :class="s.status" x-text="s.label"></span>
            </a>
        </template>
        <div class="qs-empty" x-show="failed">Não deu para carregar os alunos. Atualize a página e tente de novo.</div>
        <div class="qs-empty" x-show="!failed && results.length === 0">
            Nenhum aluno encontrado. <a href="{{ route('personal.students.create') }}">Cadastrar novo aluno</a>
        </div>
    </div>
</div>

<script>
    function studentQuickSearch(url) {
        const norm = (t) => (t || '').toString().normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
        let list = [], pending = null;
        return {
            q: '', results: [], open: false, active: 0, failed: false, done: '',
            load() {
                pending ??= fetch(url, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
                    .then((r) => { if (!r.ok || r.redirected) throw new Error('busca'); return r.json(); })
                    .then((data) => { data.forEach((s) => { s._n = norm(s.name); }); list = data; this.failed = false; })
                    .catch(() => { pending = null; this.failed = true; });
                return pending;
            },
            async search() {
                if (norm(this.q.trim()).length >= 2) await this.load();
                const q = norm(this.q.trim());
                if (q.length < 2) { this.results = []; this.open = false; return; }
                const digits = this.q.replace(/\D+/g, '');
                const words = q.split(/\s+/).filter(Boolean);
                const hits = list.filter((s) => words.every((w) => s._n.includes(w)) || (digits.length >= 3 && s.digits.includes(digits)));
                // Quem começa com o que foi digitado aparece primeiro.
                hits.sort((a, b) => (b._n.startsWith(q) - a._n.startsWith(q)) || a._n.localeCompare(b._n));
                this.results = hits.slice(0, 8);
                this.active = 0;
                this.done = this.q;
                this.open = true;
            },
            move(d) {
                if (!this.open || !this.results.length) return;
                this.active = (this.active + d + this.results.length) % this.results.length;
            },
            async go() {
                if (this.done !== this.q) await this.search(); // Enter antes de o resultado aparecer
                const s = this.results[this.active];
                if (s) window.location.href = s.url;
            },
            close() { this.open = false; this.$refs.input.blur(); },
            globalKey(e) {
                // "/" em qualquer lugar da tela (fora de campos) leva para a busca.
                if (e.key !== '/' || e.ctrlKey || e.metaKey || e.altKey) return;
                const t = e.target;
                if (t && (t.isContentEditable || ['INPUT', 'TEXTAREA', 'SELECT'].includes(t.tagName))) return;
                e.preventDefault();
                this.$refs.input.focus();
            },
            highlight(name) {
                const esc = (t) => t.replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
                const words = norm(this.q.trim()).split(/\s+/).filter((w) => w.length >= 2);
                if (!words.length) return esc(name);
                const n = norm(name);
                const marks = new Array(name.length).fill(false);
                words.forEach((w) => { let i = n.indexOf(w); while (i !== -1) { for (let k = i; k < i + w.length; k++) marks[k] = true; i = n.indexOf(w, i + w.length); } });
                let out = '', on = false;
                for (let i = 0; i < name.length; i++) {
                    if (marks[i] && !on) { out += '<mark>'; on = true; }
                    if (!marks[i] && on) { out += '</mark>'; on = false; }
                    out += esc(name[i]);
                }
                return out + (on ? '</mark>' : '');
            },
        };
    }
</script>
