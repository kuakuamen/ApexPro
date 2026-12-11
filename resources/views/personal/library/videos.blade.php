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
    .mv-sug { margin-top: 6px; max-height: 190px; overflow-y: auto; border: 1px solid #ececf3; border-radius: 12px; padding: 4px; }
    .mv-sug button { display: block; width: 100%; text-align: left; padding: 7px 10px; border-radius: 8px; font-size: 13.5px; color: #33334a; }
    .mv-sug button:hover { background: #f3f0ff; color: #6d28d9; }
    .mv-ok { font-size: 13px; color: #047857; background: #ecfdf5; border: 1px solid #a7f3d0; border-radius: 10px; padding: 9px 12px; }
</style>

<div class="mv" x-data="myVideos(@js(['items' => $items, 'videos' => $videos, 'groups' => $groups]))">
    <div>
        <span class="apx-eyebrow">Biblioteca</span>
        <h1 class="mv-title">Meus vídeos</h1>
        <p class="mv-sub">
            Seus vídeos dos exercícios (até {{ \App\Support\VideoProcessor::MAX_SECONDS }} segundos). Quando um treino novo tiver um exercício com vídeo seu,
            o seu vídeo entra sozinho no lugar do GIF. Exercício sem vídeo seu continua com o GIF da plataforma.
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
            <label class="apx-search" style="margin:0;" x-show="videos.length">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-width="2" d="M21 21l-4.35-4.35M17 11A6 6 0 115 11a6 6 0 0112 0z"/></svg>
                <input type="search" x-model="q" placeholder="Buscar nos meus vídeos…">
            </label>
            <button type="button" class="apx-btn apx-btn-primary" @click="openNew()">+ Enviar vídeo</button>
        </div>
    </div>

    <div class="mv-cats" x-show="videos.length">
        <button type="button" class="mv-cat" :class="group === '' && 'is-on'" @click="group = ''">Todos (<span x-text="videos.length"></span>)</button>
        <template x-for="g in myGroups()" :key="g">
            <button type="button" class="mv-cat" :class="group === g && 'is-on'" @click="group = g" x-text="g"></button>
        </template>
    </div>

    <div class="mv-grid" x-show="filtered().length">
        <template x-for="v in filtered()" :key="v.id">
            <div class="mv-card own">
                <div class="mv-media">
                    <video :src="v.url" :poster="v.poster || ''" muted loop playsinline preload="metadata" @mouseenter="$el.play()" @mouseleave="$el.pause()" @click="$el.paused ? $el.play() : $el.pause()"></video>
                </div>
                <div class="mv-body">
                    <div class="mv-name" x-text="v.name"></div>
                    <div class="mv-group" x-text="v.group || ''"></div>
                    <div class="mv-acts">
                        <button type="button" class="mv-btn" @click="openFor(v)">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M4 16v1a3 3 0 003 3h10a3 3 0 003-3v-1m-4-8l-4-4m0 0L8 8m4-4v12"/></svg>
                            Trocar vídeo
                        </button>
                        <button type="button" class="mv-btn del" @click="remove(v)" title="Remover meu vídeo">
                            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                        </button>
                    </div>
                </div>
            </div>
        </template>
    </div>

    <div class="mv-empty" x-show="!videos.length">
        <p style="font-size:16px;font-weight:700;color:#0b0b12;margin:0 0 6px;">Você ainda não enviou vídeos</p>
        <p style="margin:0 0 14px;">Grave o exercício no celular (até {{ \App\Support\VideoProcessor::MAX_SECONDS }} segundos) e envie aqui.</p>
        <button type="button" class="apx-btn apx-btn-primary" @click="openNew()">+ Enviar vídeo</button>
    </div>
    <div class="mv-empty" x-show="videos.length && !filtered().length">Nenhum vídeo encontrado.</div>

    {{-- Enviar vídeo --}}
    <div class="mv-back" x-show="modal" style="display:none" @click.self="!busy && (modal = null)" @keydown.escape.window="!busy && (modal = null)">
        <div class="mv-modal" x-show="modal">
            <h3 x-text="modal && modal.replace ? 'Trocar meu vídeo' : 'Enviar meu vídeo'"></h3>
            <template x-if="modal && modal.custom">
                <div style="display:flex;flex-direction:column;gap:10px;">
                    <div style="position:relative;"><label class="apx-label">Exercício</label>
                        <input type="text" class="apx-input" maxlength="120" x-model="modal.name" @input="modal.group = groupOf(modal.name) || modal.group" placeholder="Digite: supino, agachamento…" autocomplete="off">
                        <div class="mv-sug" x-show="suggest().length">
                            <template x-for="it in suggest()" :key="it.key"><button type="button" @click="modal.name = it.name; modal.group = it.group || ''" x-text="it.name"></button></template>
                        </div>
                    </div>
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
        q: '', group: '', modal: null, file: null, busy: false, pct: 0, err: '',
        myGroups() { return this.groups.filter(g => this.videos.some(v => v.group === g)).concat([...new Set(this.videos.map(v => v.group).filter(g => g && !this.groups.includes(g)))]); },
        filtered() {
            const q = norm(this.q).trim();
            return this.videos.filter(v => (!q || norm(v.name).includes(q)) && (this.group === '' || v.group === this.group));
        },
        groupOf(name) { const k = norm(name).replace(/[^a-z0-9]+/g, ' ').trim(); const it = this.items.find(i => i.key === k); return it ? it.group : ''; },
        suggest() {
            if (!this.modal) return [];
            const q = norm(this.modal.name).trim();
            if (q.length < 2) return [];
            const list = this.items.filter(i => norm(i.name).includes(q));
            return list.length === 1 && norm(list[0].name) === q ? [] : list.slice(0, 30);
        },
        openFor(v) { this.modal = { name: v.name, group: v.group || '', custom: false, replace: v.id }; this.file = null; this.err = ''; },
        openNew() { this.modal = { name: '', group: '', custom: true, replace: null }; this.file = null; this.err = ''; },
        async send() {
            if (!this.modal) return;
            const name = (this.modal.name || '').trim();
            if (!name) { this.err = 'Escolha o exercício.'; return; }
            const same = !this.modal.replace && this.videos.find(x => x.key === norm(name).replace(/[^a-z0-9]+/g, ' ').trim());
            if (same) this.modal.replace = same.id; // já tinha vídeo deste exercício: troca
            this.busy = true; this.pct = 0; this.err = '';
            try {
                const v = await apxVideo.upload({ file: this.file, name, group: this.modal.group, replaceId: this.modal.replace }, (p) => this.pct = p);
                this.videos = this.videos.filter(x => x.id !== this.modal.replace);
                this.videos.unshift(v);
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
