@extends('layouts.app')
@section('title', 'Revisar alunos')
@section('theme', 'light')

@php
    $labels = \App\Support\StudentImport::STATUS_LABELS;
    // 45999112233 → (45) 99911-2233 (só para mostrar; ao salvar volta a ser só números)
    $fmtPhone = fn ($p) => preg_match('/^(\d{2})(\d{4,5})(\d{4})$/', (string) $p, $m) ? "({$m[1]}) {$m[2]}-{$m[3]}" : $p;
    $counts = collect($rows)->countBy(fn ($r) => $labels[$r['status']][1] ?? 'warn');
@endphp

@section('content')
@include('personal.imports._style')
<style>
    .rv-sum { display:flex; flex-wrap:wrap; gap:10px; margin:4px 0 16px; }
    .rv-pill { font-size:13px; font-weight:700; padding:7px 12px; border-radius:99px; }
    .rv-ok { background:#ecfdf5; color:#047857; }
    .rv-warn { background:#fffbeb; color:#b45309; }
    .rv-skip { background:#f1f2f7; color:#5b5b70; }
    .rv-wrap { overflow-x:auto; border:1px solid var(--imp-line); border-radius:16px; background:#fff; }
    .rv { width:100%; border-collapse:collapse; font-size:14px; min-width:1000px; }
    .rv th { text-align:left; font-size:11.5px; letter-spacing:.06em; text-transform:uppercase; color:var(--imp-mute); padding:12px 10px; background:#fafbfd; border-bottom:1px solid var(--imp-line); }
    .rv td { padding:8px 10px; border-bottom:1px solid #f1f2f7; vertical-align:middle; }
    .rv tr:last-child td { border-bottom:0; }
    .rv tr.is-off td:not(:first-child) { opacity:.45; }
    .rv input[type=text], .rv input[type=email], .rv input[type=date], .rv select { width:100%; border:1.5px solid transparent; border-radius:9px; padding:7px 9px; font:inherit; font-size:13.5px; background:transparent; color:var(--imp-ink); }
    .rv input:hover, .rv select:hover { border-color:#e2e4ee; }
    .rv input:focus, .rv select:focus { outline:none; border-color:#8b5cf6; background:#fff; }
    .rv input.is-bad { border-color:#fcd34d; background:#fffbeb; }
    .rv .ck { width:18px; height:18px; accent-color:#14b8a6; cursor:pointer; }
    .rv-bar { position:sticky; bottom:0; z-index:20; display:flex; justify-content:space-between; align-items:center; gap:14px; flex-wrap:wrap; margin-top:16px; padding:14px 18px; background:rgba(255,255,255,.96); border:1px solid var(--imp-line); border-radius:16px; box-shadow:0 -6px 24px rgba(20,20,40,.06); }
    .rv-bar p { font-size:14px; color:#3a3a4d; }
</style>
<div class="imp">
    <a href="{{ route('personal.imports.students') }}" class="imp-back">← Enviar outro arquivo</a>
    <p class="imp-eyebrow">Cadastro de alunos · revisão</p>
    <h1 class="imp-title">Confira a lista antes de cadastrar</h1>
    <p class="imp-sub">Lido de <b>{{ $source }}</b>. Clique em qualquer campo para corrigir. Só os alunos marcados serão cadastrados.</p>

    @include('personal.imports._warn')

    <div class="rv-sum">
        <span class="rv-pill rv-ok">{{ $counts['ok'] ?? 0 }} prontos</span>
        @if($counts['warn'] ?? 0)<span class="rv-pill rv-warn">{{ $counts['warn'] }} precisam de ajuste</span>@endif
        @if($counts['skip'] ?? 0)<span class="rv-pill rv-skip">{{ $counts['skip'] }} serão pulados</span>@endif
        @if($room !== null)<span class="rv-pill rv-skip">Seu plano ainda comporta {{ $room }} {{ $room === 1 ? 'aluno' : 'alunos' }}</span>@endif
    </div>

    <form method="POST" action="{{ route('personal.imports.students.save') }}" id="rv-form">
        @csrf
        <input type="hidden" name="rows_json" id="rv-json">
        <div class="rv-wrap">
            <table class="rv">
                <thead><tr>
                    <th style="width:44px"><input type="checkbox" class="ck" id="rv-all" title="Marcar todos"></th>
                    <th style="min-width:190px">Nome</th><th style="min-width:230px">E-mail</th><th style="width:160px">Telefone</th><th style="width:150px">Nascimento</th><th style="width:96px">Sexo</th><th style="width:170px">Situação</th>
                </tr></thead>
                <tbody>
                @foreach($rows as $r)
                    @php [$label, $tone] = $labels[$r['status']] ?? ['Conferir', 'warn']; @endphp
                    <tr data-row data-tone="{{ $tone }}">
                        <td><input type="checkbox" class="ck" data-k="include" @checked($tone === 'ok')></td>
                        <td><input type="text" data-k="name" value="{{ $r['name'] }}" class="{{ $r['name'] === '' ? 'is-bad' : '' }}" placeholder="Nome do aluno"></td>
                        <td><input type="email" data-k="email" value="{{ $r['email'] }}" class="{{ in_array($r['status'], ['missing_email', 'invalid_email']) ? 'is-bad' : '' }}" placeholder="falta o e-mail"></td>
                        <td><input type="text" data-k="phone" value="{{ $fmtPhone($r['phone']) }}" placeholder="—"></td>
                        <td><input type="date" data-k="birth_date" value="{{ $r['birth_date'] }}"></td>
                        <td><select data-k="gender"><option value="">—</option><option value="M" @selected($r['gender'] === 'M')>M</option><option value="F" @selected($r['gender'] === 'F')>F</option></select></td>
                        <td><span class="rv-pill rv-{{ $tone }}">{{ $label }}</span></td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>

        <div class="rv-bar">
            <p><b id="rv-count">0</b> alunos marcados para cadastrar</p>
            <button type="submit" class="imp-btn" id="rv-save">Cadastrar alunos marcados</button>
        </div>
    </form>
</div>
<script>
(() => {
    const rows = [...document.querySelectorAll('[data-row]')];
    const all = document.getElementById('rv-all');
    const count = document.getElementById('rv-count');
    const save = document.getElementById('rv-save');
    const okEmail = v => /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v.trim());
    const refresh = () => {
        let n = 0;
        rows.forEach(tr => {
            const on = tr.querySelector('[data-k=include]').checked;
            tr.classList.toggle('is-off', !on);
            if (on) n++;
        });
        count.textContent = n;
        save.disabled = n === 0;
        all.checked = n === rows.length;
    };
    rows.forEach(tr => {
        tr.querySelector('[data-k=include]').addEventListener('change', refresh);
        const email = tr.querySelector('[data-k=email]');
        const name = tr.querySelector('[data-k=name]');
        // Corrigiu o e-mail ou o nome de uma linha "precisa de ajuste": já marca para cadastrar.
        const fix = () => {
            const good = okEmail(email.value) && name.value.trim() !== '';
            email.classList.toggle('is-bad', !okEmail(email.value));
            name.classList.toggle('is-bad', name.value.trim() === '');
            if (tr.dataset.tone === 'warn' && good) { tr.querySelector('[data-k=include]').checked = true; refresh(); }
        };
        email.addEventListener('input', fix);
        name.addEventListener('input', fix);
    });
    all.addEventListener('change', () => { rows.forEach(tr => tr.querySelector('[data-k=include]').checked = all.checked); refresh(); });
    document.getElementById('rv-form').addEventListener('submit', () => {
        const data = rows.filter(tr => tr.querySelector('[data-k=include]').checked).map(tr => {
            const o = { include: 1 };
            tr.querySelectorAll('[data-k]').forEach(el => { if (el.dataset.k !== 'include') o[el.dataset.k] = el.value; });
            return o;
        });
        document.getElementById('rv-json').value = JSON.stringify(data);
        save.disabled = true;
        save.textContent = 'Cadastrando…';
    });
    refresh();
})();
</script>
@endsection
