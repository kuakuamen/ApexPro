{{-- Busca rápida de aluno (Tela Inicial). Só os alunos do personal logado entram na lista; o filtro roda no navegador. --}}
@php
    /** @var \App\Models\User $qsPersonal */
    $qsPersonal = auth()->user();
    $qsStudents = $qsPersonal->students()->orderBy('name')->get(['users.id', 'users.name', 'users.phone', 'users.profile_photo_path']);
    $qsStatuses = \App\Support\StudentStatus::forStudents($qsPersonal, $qsStudents);
    $qsList = $qsStudents->map(fn ($s) => [
        'id' => $s->id,
        'name' => $s->name,
        'phone' => $s->phone,
        'digits' => preg_replace('/\D+/', '', (string) $s->phone),
        'photo' => $s->profile_photo_url,
        'status' => $qsStatuses[$s->id]['status'] ?? 'ativo',
        'label' => $qsStatuses[$s->id]['label'] ?? 'Ativo',
        'url' => route('personal.students.show', $s->id),
    ])->values();
@endphp

<style>
    .apx-hero.apx-hero-search { overflow: visible; z-index: 5; }
    .apx-hero.apx-hero-search::before { border-radius: inherit; }
    .qs-wrap { position: relative; margin-top: 18px; z-index: 20; }
    .qs-box { display: flex; align-items: center; gap: 10px; height: 48px; padding: 0 16px; border-radius: 14px; background: rgba(255,255,255,.06); border: 1px solid rgba(255,255,255,.14); transition: border-color .15s, background .15s, box-shadow .15s; }
    .qs-box:focus-within { border-color: rgba(34,211,238,.7); background: rgba(255,255,255,.09); box-shadow: 0 0 0 4px rgba(34,211,238,.12); }
    .qs-box svg { flex: none; color: #8d8da6; }
    .qs-input { flex: 1; min-width: 0; height: 100%; background: transparent; border: 0; outline: 0; color: #fff; font-size: 15px; }
    .qs-input::placeholder { color: #8d8da6; }
    .qs-input::-webkit-search-cancel-button, .qs-input::-webkit-search-decoration { -webkit-appearance: none; display: none; }
    .qs-kbd { flex: none; font-size: 11px; font-weight: 700; color: #8d8da6; border: 1px solid rgba(255,255,255,.18); border-radius: 6px; padding: 2px 7px; }
    .qs-clear { flex: none; background: none; border: 0; color: #8d8da6; cursor: pointer; font-size: 18px; line-height: 1; padding: 4px; }
    .qs-drop { position: absolute; left: 0; right: 0; top: calc(100% + 8px); background: #fff; border-radius: 14px; box-shadow: 0 22px 50px rgba(17,17,34,.28); border: 1px solid #ececf3; overflow: hidden; z-index: 50; max-height: 420px; overflow-y: auto; }
    .qs-item { display: flex; align-items: center; gap: 12px; padding: 10px 14px; text-decoration: none; color: #0b0b12; border-bottom: 1px solid #f2f2f7; }
    .qs-item:last-child { border-bottom: 0; }
    .qs-item.is-active, .qs-item:hover { background: #f4f3ff; }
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
    @media (max-width: 640px) { .qs-kbd { display: none; } .qs-drop { max-height: 60vh; } }
</style>

<div class="qs-wrap" x-data="studentQuickSearch(@js($qsList))" @click.outside="open = false" @keydown.window="globalKey($event)">
    <label class="qs-box">
        <svg width="18" height="18" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z"/></svg>
        <input x-ref="input" type="search" class="qs-input" placeholder="Buscar aluno pelo nome ou telefone..." autocomplete="off" aria-label="Buscar aluno"
               x-model="q" @input.debounce.120ms="search()" @focus="if (q.trim().length >= 2) open = true"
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
        <div class="qs-empty" x-show="results.length === 0">
            Nenhum aluno encontrado. <a href="{{ route('personal.students.create') }}">Cadastrar novo aluno</a>
        </div>
    </div>
</div>

<script>
    function studentQuickSearch(list) {
        const norm = (t) => (t || '').toString().normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
        list.forEach((s) => { s._n = norm(s.name); });
        return {
            q: '', results: [], open: false, active: 0,
            search() {
                const q = norm(this.q.trim());
                if (q.length < 2) { this.results = []; this.open = false; return; }
                const digits = this.q.replace(/\D+/g, '');
                const words = q.split(/\s+/).filter(Boolean);
                const hits = list.filter((s) => words.every((w) => s._n.includes(w)) || (digits.length >= 3 && s.digits.includes(digits)));
                // Quem começa com o que foi digitado aparece primeiro.
                hits.sort((a, b) => (b._n.startsWith(q) - a._n.startsWith(q)) || a._n.localeCompare(b._n));
                this.results = hits.slice(0, 8);
                this.active = 0;
                this.open = true;
            },
            move(d) {
                if (!this.open || !this.results.length) return;
                this.active = (this.active + d + this.results.length) % this.results.length;
            },
            go() {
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
