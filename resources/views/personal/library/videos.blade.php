@extends('layouts.app')

@section('theme', 'light')

@section('content')
<style>
    .mv { padding: 24px 0 48px; display: flex; flex-direction: column; gap: 18px; }
    .mv-title { margin-top: 6px; font-size: 28px; font-weight: 800; color: #0b0b12; }
    .mv-sub { margin-top: 4px; font-size: 14px; color: #6b6b80; max-width: 760px; line-height: 1.5; }
    .mv-tools { display: flex; flex-wrap: wrap; gap: 12px; align-items: center; justify-content: space-between; }
    .mv-cats { display: flex; flex-wrap: wrap; gap: 8px; }
    .mv-cat { font-size: 13px; font-weight: 600; color: #33334a; background: #fff; border: 1px solid #e4e4ee; border-radius: 999px; padding: 6px 13px; cursor: pointer; }
    .mv-cat:hover { border-color: #8b5cf6; color: #6d28d9; }
    .mv-cat.is-on { background: #0b0b12; color: #fff; border-color: #0b0b12; }
    .mv-cat.mine.is-on { background: linear-gradient(135deg, #22d3ee, #6366f1 50%, #a855f7); border-color: transparent; }
    .mv-grid { display: grid; gap: 14px; grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)); }
    .mv-card { display: flex; flex-direction: column; background: #fff; border: 1px solid #ececf3; border-radius: 16px; overflow: hidden; box-shadow: 0 6px 20px rgba(17, 17, 34, .04); }
    .mv-card.own { border-color: #d9d3fb; box-shadow: 0 10px 26px rgba(99, 102, 241, .12); }
    .mv-media { position: relative; aspect-ratio: 4 / 3; background: #f4f4f8; display: flex; align-items: center; justify-content: center; }
    .mv-media img, .mv-media video { width: 100%; height: 100%; object-fit: contain; background: #fff; }
    .mv-media .none { font-size: 12px; color: #9a9ab0; }
    .mv-badge { position: absolute; top: 8px; left: 8px; font-size: 11px; font-weight: 800; color: #fff; padding: 4px 9px; border-radius: 999px; background: linear-gradient(135deg, #22d3ee, #6366f1 50%, #a855f7); box-shadow: 0 4px 12px rgba(99, 102, 241, .35); }
    .mv-body { padding: 11px 13px 13px; display: flex; flex-direction: column; gap: 8px; flex: 1; }
    .mv-name { font-size: 14px; font-weight: 700; color: #0b0b12; line-height: 1.3; }
    .mv-group { font-size: 11.5px; font-weight: 700; color: #7c3aed; }
    .mv-acts { margin-top: auto; display: flex; gap: 6px; }
    .mv-btn { flex: 1; display: inline-flex; align-items: center; justify-content: center; gap: 6px; height: 34px; border-radius: 999px; font-size: 12.5px; font-weight: 700; border: 1px solid #e4e4ee; background: #fff; color: #33334a; cursor: pointer; }
    .mv-btn:hover { border-color: #8b5cf6; color: #6d28d9; }
    .mv-btn.fill { border: 0; color: #fff; background: linear-gradient(135deg, #22d3ee, #6366f1 50%, #a855f7); }
    .mv-btn.del { flex: 0 0 34px; color: #e11d48; }
    .mv-btn svg { width: 15px; height: 15px; }
    .mv-more { align-self: center; }
    .mv-empty { text-align: center; padding: 40px 20px; border: 1.5px dashed #d9d3fb; border-radius: 16px; color: #6b6b80; }
    .mv-back { position: fixed; inset: 0; z-index: 80; background: rgba(11, 11, 18, .55); display: flex; align-items: center; justify-content: center; padding: 16px; }
    .mv-modal { width: 100%; max-width: 440px; background: #fff; border-radius: 20px; padding: 22px; box-shadow: 0 30px 80px rgba(0, 0, 0, .35); display: flex; flex-direction: column; gap: 14px; }
    .mv-modal h3 { margin: 0; font-size: 18px; font-weight: 800; color: #0b0b12; }
    .mv-modal p { margin: 0; font-size: 13.5px; color: #6b6b80; line-height: 1.5; }
    .mv-drop { display: flex; flex-direction: column; align-items: center; gap: 6px; padding: 22px 14px; border: 1.5px dashed #c9bdfb; border-radius: 14px; background: #faf8ff; cursor: pointer; text-align: center; font-size: 13.5px; color: #4c1d95; font-weight: 600; }
    .mv-drop small { font-weight: 500; color: #8a8aa0; }
    .mv-bar { height: 8px; border-radius: 999px; background: #efeff6; overflow: hidden; }
    .mv-bar i { display: block; height: 100%; background: linear-gradient(90deg, #22d3ee, #6366f1, #a855f7); transition: width .2s; }
    .mv-err { font-size: 13px; color: #be123c; background: #fff1f2; border: 1px solid #fecdd3; border-radius: 10px; padding: 9px 12px; }
    .mv-ok { font-size: 13px; color: #047857; background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 10px; padding: 9px 12px; }
</style>

<div class="mv" x-data="myVideos(@js(['items' => $items, 'videos' => $videos, 'groups' => $groups]))">
    <div>
        <span class="apx-eyebrow">Biblioteca</span>
        <h1 class="mv-title">Meus vídeos</h1>
        <p class="mv-sub">
            Envie seus próprios vídeos dos exercícios (até {{ \App\Support\VideoProcessor::MAX_SECONDS }} segundos).
            Depois, no treino do aluno, toque em <b>Substituir vídeo</b> no exercício para trocar o GIF da plataforma pelo seu vídeo.
            Quem não quiser gravar não precisa fazer nada: os GIFs continuam funcionando.
        </p>
    </div>

    @if(session('success'))<div class="mv-ok">{{ session('success') }}</div>@endif

    <div class="mv-tools">
        <div class="apx-tabs">
            <a href="{{ route('personal.library.index', 'treinos') }}" class="apx-tab">Treinos <span class="apx-count">{{ $counts['treinos'] }}</span></a>
            <a href="{{ route('personal.library.index', 'dietas') }}" class="apx-tab">Dietas <span class="apx-count">{{ $counts['dietas'] }}</span></a>
            <a href="{{ route('personal.videos.index') }}" class="apx-tab is-on">Meus vídeos <span class="apx-count" x-text="videos.length">{{ $counts['videos'] }}</span></a>
        </div>
        <div style="display:flex;gap:10px;flex-wrap:wrap;align-items:center;">
            <label class="apx-search" style="margin:0;">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/></svg>
                <input type="search" x-model="q" @input="limit = 24" placeholder="Buscar exercício: supino, agachamento…">
            </label>
            <button type="button" class="apx-btn apx-btn-primary" @click="openNew()">+ Vídeo de outro exercício</button>
        </div>
    </div>

    <div class="mv-cats">
        <button type="button" class="mv-cat" :class="group === '' && 'is-on'" @click="group = ''; limit = 24">Todos</button>
        <button type="button" class="mv-cat mine" :class="group === '*' && 'is-on'" @click="group = '*'; limit = 24">Com meu vídeo (<span x-text="videos.length"></span>)</button>
        <template x-for="g in groups" :key="g">
            <button type="button" class="mv-cat" :class="group === g && 'is-on'" @click="group = g; limit = 24" x-text="g"></button>
        </template>
    </div>

    <div class="mv-grid" x-show="filtered().length">
        <template x-for="it in filtered().slice(0, limit)" :key="it.key">
            <div class="mv-card" :class="mine(it) && 'own'">
                <div class="mv-media">
                    <template x-if="mine(it)">
                        <video :src="mine(it).url" :poster="mine(it).poster || ''" muted loop playsinline preload="metadata" @mouseenter="$el.play()" @mouseleave="$el.pause()" @click="$el.paused ? $el.play() : $el.pause()"></video>
                    </template>
                    <template x-if="!mine(it) && it.gif"><img :src="it.gif" alt="" loading="lazy"></template>
                    <template x-if="!mine(it) && !it.gif"><span class="none">Sem GIF</span></template>
                    <span class="mv-badge" x-show="mine(it)">Seu vídeo</span>
                </div>
                <div class="mv-body">
                    <div class="mv-name" x-text="it.name"></div>
                    <div class="mv-group" x-text="it.group || ''"></div>
                    <div class="mv-acts">
                        <button type="button" class="mv-btn" :class="!mine(it) && 'fill'" @click="openFor(it)">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                            <span x-text="mine(it) ? 'Trocar vídeo' : 'Enviar meu vídeo'"></span>
                        </button>
                        <button type="button" class="mv-btn del" x-show="mine(it)" @click="remove(mine(it))" title="Remover meu vídeo">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                    </div>
                </div>
            </div>
        </template>
    </div>
    <button type="button" class="apx-btn mv-more" x-show="filtered().length > limit" @click="limit += 24">Ver mais exercícios</button>

    <div class="mv-empty" x-show="!filtered().length">
        <span x-show="group === '*'">Você ainda não enviou nenhum vídeo. Escolha um exercício e toque em <b>Enviar meu vídeo</b>.</span>
        <span x-show="group !== '*'">Nenhum exercício encontrado. Se for um exercício seu, use <b>+ Vídeo de outro exercício</b>.</span>
    </div>

    {{-- Enviar vídeo --}}
    <div class="mv-back" x-show="modal" style="display:none" @click.self="!busy && (modal = null)" @keydown.escape.window="!busy && (modal = null)">
        <div class="mv-modal" x-show="modal">
            <h3 x-text="modal && modal.replace ? 'Trocar meu vídeo' : 'Enviar meu vídeo'"></h3>
            <template x-if="modal && modal.custom">
                <div style="display:flex;flex-direction:column;gap:10px;">
                    <div><label class="apx-label">Nome do exercício</label><input type="text" class="apx-input" maxlength="120" x-model="modal.name" placeholder="Ex.: Agachamento no banco com halter"></div>
                    <div><label class="apx-label">Grupo muscular</label>
                        <select class="apx-input" x-model="modal.group"><option value="">Escolha…</option><template x-for="g in groups" :key="'o' + g"><option :value="g" x-text="g"></option></template></select>
                    </div>
                </div>
            </template>
            <p x-show="modal && !modal.custom"><b x-text="modal && modal.name"></b><br>Vídeo de até {{ \App\Support\VideoProcessor::MAX_SECONDS }} segundos, gravado no celular ou do computador.</p>
            <label class="mv-drop" x-show="!busy">
                <svg style="width:26px;height:26px;" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                <span x-text="file ? file.name : 'Escolher vídeo'"></span>
                <small>MP4 ou vídeo do iPhone · até {{ \App\Support\VideoProcessor::MAX_SECONDS }} s</small>
                <input type="file" accept="video/*" style="display:none" @change="file = $event.target.files[0]; err = ''">
            </label>
            <div x-show="busy" style="display:flex;flex-direction:column;gap:8px;">
                <div class="mv-bar"><i :style="'width:' + pct + '%'"></i></div>
                <p x-text="pct < 100 ? 'Enviando… ' + pct + '%' : 'Preparando o vídeo para abrir em qualquer celular… pode levar alguns segundos.'"></p>
            </div>
            <div class="mv-err" x-show="err" x-text="err"></div>
            <div style="display:flex;gap:8px;justify-content:flex-end;">
                <button type="button" class="apx-btn" @click="modal = null" :disabled="busy">Cancelar</button>
                <button type="button" class="apx-btn apx-btn-primary" @click="send()" :disabled="busy || !file">Salvar vídeo</button>
            </div>
        </div>
    </div>
</div>

@include('personal.library._video_upload')
<script>
function myVideos(data) {
    const norm = (t) => (t || '').toLowerCase().normalize('NFD').replace(/[̀-ͯ]/g, '');
    return {
        items: data.items || [], videos: data.videos || [], groups: data.groups || [],
        q: '', group: '', limit: 24, modal: null, file: null, busy: false, pct: 0, err: '',
        mine(it) { return this.videos.find(v => v.key === it.key) || null; },
        filtered() {
            const q = norm(this.q).trim();
            return this.items.filter(it =>
                (!q || norm(it.name).includes(q)) &&
                (this.group === '' || (this.group === '*' ? this.mine(it) : it.group === this.group)));
        },
        openFor(it) { const v = this.mine(it); this.modal = { name: it.name, group: it.group || '', custom: false, replace: v ? v.id : null }; this.file = null; this.err = ''; },
        openNew() { this.modal = { name: '', group: '', custom: true, replace: null }; this.file = null; this.err = ''; },
        async send() {
            if (!this.modal) return;
            const name = (this.modal.name || '').trim();
            if (!name) { this.err = 'Escreva o nome do exercício.'; return; }
            this.busy = true; this.pct = 0; this.err = '';
            try {
                const v = await apxVideo.upload({ file: this.file, name, group: this.modal.group, replaceId: this.modal.replace }, (p) => this.pct = p);
                this.videos = this.videos.filter(x => x.id !== this.modal.replace);
                this.videos.unshift(v);
                if (!this.items.find(i => i.key === v.key)) this.items.unshift({ name: v.name, key: v.key, group: v.group, gif: null });
                if (v.group && !this.groups.includes(v.group)) this.groups.push(v.group);
                this.modal = null;
            } catch (e) { this.err = e.message; }
            this.busy = false;
        },
        async remove(v) {
            if (!confirm('Remover seu vídeo de "' + v.name + '"? Nos treinos dos alunos esse exercício volta para o GIF da plataforma.')) return;
            const r = await fetch(@js(url('/personal/biblioteca/videos')) + '/' + v.id, { method: 'DELETE', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content, Accept: 'application/json' } });
            if (r.ok) this.videos = this.videos.filter(x => x.id !== v.id); else alert('Não deu para remover agora. Tente de novo.');
        },
    };
}
</script>
@endsection
