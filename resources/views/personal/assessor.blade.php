@extends('layouts.app')

@section('theme', 'light')

@section('content')
@php
    $apexWa = config('services.assistant.whatsapp_number');
    $me = auth()->user();
    $hasPhone = strlen(preg_replace('/\D+/', '', (string) $me->phone)) >= 10;
    $ai = app(\App\Services\AiQuotaService::class)->status($me);
    $areas = [
        ['Alunos', '#3b82f6', 'M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z',
            'Cadastra, procura e edita alunos, e ativa ou inativa o acesso.', ['Cadastra o Pedro Silva, 45 99999-0000', 'Qual o telefone da Ana?']],
        ['Avaliação física', '#f59e0b', 'M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2',
            'Anota peso, medidas e dobras e calcula o % de gordura no protocolo que você escolher.', ['Avaliação da Ana: 68 kg, cintura 74, abdômen 80…', 'Usa Pollock 7 nas dobras do Lucas']],
        ['Avaliação com IA', '#8b5cf6', 'M13 10V3L4 14h7v7l9-11h-7z',
            'Você manda as fotos e ele faz a análise postural e sugere o treino.', ['Faz a avaliação da Bia (manda as fotos)', 'Analisa a postura do Pedro']],
        ['Treinos', '#f97316', 'M4 6h16M4 12h16M4 18h7',
            'Monta treino com IA ou do jeito que você ditar, ativa, inativa e manda o PDF.', ['Monta um treino 3x na semana pra Bia', 'Treino A do Lucas: supino 4x10, remada 4x12']],
        ['Dietas', '#84cc16', 'M12 6V4m0 0a2 2 0 110 4m0-4a2 2 0 100 4M6 20h12a2 2 0 002-2V9a2 2 0 00-2-2H6a2 2 0 00-2 2v9a2 2 0 002 2z',
            'Monta a dieta com calorias e macros e manda o PDF.', ['Dieta de 1800 kcal pro Lucas', 'Troca o jantar da Ana por algo mais leve']],
        ['Evolução', '#10b981', 'M7 12l3-3 3 3 4-4M8 21l4-4 4 4M3 4h18M4 4h16v12a1 1 0 01-1 1H5a1 1 0 01-1-1V4z',
            'Mostra a evolução do aluno e compara as fotos de duas avaliações.', ['Como está a evolução da Camila?', 'Compara a primeira avaliação do Lucas com a de agora']],
        ['Agenda', '#a855f7', 'M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z',
            'Marca avaliações, aulas e reposições e te lembra 1 hora antes.', ['Anota avaliação do Pedro terça às 8h', 'O que eu tenho amanhã?']],
        ['Financeiro', '#22c55e', 'M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z',
            'Mostra quem está devendo e o que vai vencer, e dá baixa em pagamentos.', ['Quem está devendo este mês?', 'O Rafael pagou R$ 250 no Pix, dá baixa']],
    ];
@endphp

<style>
    .ma { padding: 24px 0 48px; display: flex; flex-direction: column; gap: 22px; }
    .ma-title { margin-top: 6px; font-size: 28px; font-weight: 800; color: #0b0b12; }
    .ma-sub { margin-top: 4px; font-size: 14px; color: #6b6b80; }
    .ma-hero { position: relative; overflow: hidden; display: grid; gap: 20px; grid-template-columns: 1fr; align-items: center; padding: 24px 26px; border-radius: 18px; background: #fff; border: 1px solid rgba(37, 211, 102, .35); box-shadow: 0 10px 30px rgba(37, 211, 102, .10); }
    .ma-hero::before { content: ""; position: absolute; inset: 0; pointer-events: none; background: radial-gradient(420px 220px at 100% 0%, rgba(37, 211, 102, .13), transparent 70%); }
    .ma-hero > * { position: relative; }
    @media (min-width: 1000px) { .ma-hero { grid-template-columns: minmax(0, 1fr) auto; } }
    .ma-top { display: flex; align-items: center; gap: 14px; }
    .ma-logo { width: 52px; height: 52px; border-radius: 15px; display: flex; align-items: center; justify-content: center; background: #25D366; color: #fff; box-shadow: 0 8px 20px rgba(37, 211, 102, .35); flex-shrink: 0; }
    .ma-h { font-size: 20px; font-weight: 800; color: #0b0b12; }
    .ma-p { margin-top: 10px; font-size: 14px; color: #55556a; line-height: 1.6; max-width: 680px; }
    .ma-side { display: flex; flex-direction: column; align-items: flex-start; gap: 10px; }
    @media (min-width: 1000px) { .ma-side { align-items: flex-end; text-align: right; } }
    .ma-phone { font-size: 12.5px; color: #6b6b80; }
    .ma-phone b { color: #0b0b12; }
    .ma-warn { font-size: 12.5px; color: #b45309; background: #fffbeb; border: 1px solid #fde68a; border-radius: 10px; padding: 7px 11px; }
    .ma-warn a { font-weight: 700; text-decoration: underline; }
    .ma-off { font-size: 13.5px; color: #55556a; background: #f6f6fa; border: 1px dashed #d4d4e0; border-radius: 12px; padding: 12px 14px; max-width: 320px; }
    .ma-h2 { font-size: 17px; font-weight: 800; color: #0b0b12; }
    .ma-steps { display: grid; gap: 12px; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); }
    .ma-step { display: flex; gap: 12px; padding: 16px; border-radius: 14px; background: #fff; border: 1px solid #ececf3; }
    .ma-step i { width: 30px; height: 30px; border-radius: 10px; flex-shrink: 0; display: flex; align-items: center; justify-content: center; font-style: normal; font-weight: 800; color: #fff; background: var(--apx-grad); }
    .ma-step b { display: block; font-size: 14px; color: #0b0b12; }
    .ma-step span { font-size: 13px; color: #6b6b80; line-height: 1.5; }
    .ma-grid { display: grid; gap: 14px; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); }
    .ma-area { display: flex; flex-direction: column; gap: 10px; padding: 16px 18px; border-radius: 16px; background: #fff; border: 1px solid #ececf3; box-shadow: 0 6px 20px rgba(17, 17, 34, .04); }
    .ma-area-top { display: flex; align-items: center; gap: 10px; }
    .ma-area-ico { width: 34px; height: 34px; border-radius: 10px; display: flex; align-items: center; justify-content: center; color: var(--c); background: color-mix(in srgb, var(--c) 13%, transparent); }
    .ma-area-ico svg { width: 18px; height: 18px; }
    .ma-area-name { font-size: 15px; font-weight: 700; color: #0b0b12; }
    .ma-area-desc { font-size: 13px; color: #6b6b80; line-height: 1.5; }
    .ma-msg { cursor: pointer; border: 0; text-align: left; font-family: inherit; align-self: flex-start; max-width: 100%; font-size: 13px; color: #1f2d24; background: #dcf8c6; border-radius: 12px 12px 12px 4px; padding: 7px 11px; box-shadow: 0 1px 1px rgba(0, 0, 0, .06); }
    .ma-notes { display: grid; gap: 10px; padding: 18px 20px; border-radius: 16px; background: linear-gradient(135deg, rgba(34,211,238,.07), rgba(168,85,247,.07)); border: 1px solid #e9e5ff; }
    .ma-notes p { font-size: 13.5px; color: #33334a; line-height: 1.55; }
    .ma-notes b { color: #0b0b12; }
</style>

<div class="ma">
    <div>
        <span class="apx-eyebrow">Assessor Apex</span>
        <h1 class="ma-title">Meu assessor</h1>
        <p class="ma-sub">Converse com ele aqui no painel, escrevendo ou falando, ou pelo WhatsApp. É o mesmo assessor.</p>
    </div>

    @include('personal.partials.assessor-chat', ['transcript' => $assessorTranscript ?? [], 'pending' => $assessorPending ?? [], 'ai' => $ai])

    <div class="ma-hero">
        <div>
            <div class="ma-top">
                <span class="ma-logo">
                    <svg width="28" height="28" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.04 2C6.58 2 2.13 6.45 2.13 11.91c0 1.75.46 3.45 1.32 4.95L2.05 22l5.25-1.38c1.45.79 3.08 1.21 4.74 1.21 5.46 0 9.91-4.45 9.91-9.91C21.95 6.45 17.5 2 12.04 2zm5.8 14.02c-.24.69-1.42 1.32-1.96 1.37-.5.05-1.13.07-1.82-.11-.42-.13-.96-.31-1.65-.61-2.9-1.25-4.79-4.17-4.94-4.36-.14-.19-1.18-1.57-1.18-3s.75-2.13 1.02-2.42c.26-.29.57-.36.76-.36h.55c.18 0 .42-.07.65.5.24.57.81 1.98.88 2.12.07.14.12.31.02.5-.09.19-.14.31-.28.48-.14.17-.3.37-.43.5-.14.14-.29.29-.12.57.17.29.74 1.22 1.59 1.98 1.09.97 2.01 1.27 2.3 1.41.29.14.45.12.62-.07.17-.19.71-.83.9-1.12.19-.29.38-.24.64-.14.26.09 1.67.79 1.96.93.29.14.48.21.55.33.07.12.07.69-.17 1.38z"/></svg>
                </span>
                <div>
                    <p class="ma-h">Também pelo WhatsApp</p>
                    <p class="ma-sub" style="margin-top:2px;">Restam <b style="color:#0b0b12;">{{ $ai['remaining'] }}</b> análises de IA hoje (painel e WhatsApp juntos).</p>
                </div>
            </div>
            <p class="ma-p">Cadastre alunos, faça avaliações com fotos, monte treinos e dietas, marque compromissos e veja o financeiro só mandando mensagem. Tudo o que ele faz aparece aqui no painel na mesma hora.</p>
        </div>
        <div class="ma-side">
            @if($apexWa)
                <x-apex-whatsapp-button size="lg" />
                @if($hasPhone)
                    <p class="ma-phone">Ele reconhece você pelo celular <b>{{ $me->phone }}</b></p>
                @else
                    <p class="ma-warn">Para o assessor reconhecer você, <a href="{{ route('personal.profile') }}">cadastre seu celular no perfil</a>.</p>
                @endif
            @else
                <p class="ma-off">O WhatsApp do assessor está sendo ativado. Assim que estiver pronto, o botão para chamar aparece aqui.</p>
            @endif
        </div>
    </div>

    <div style="display:flex;flex-direction:column;gap:12px;">
        <p class="ma-h2">Como começar no WhatsApp</p>
        <div class="ma-steps">
            <div class="ma-step"><i>1</i><div><b>Toque em "Chame seu assessor"</b><span>Abre o WhatsApp com a conversa pronta. Salve o contato para achar fácil.</span></div></div>
            <div class="ma-step"><i>2</i><div><b>Mande um "oi"</b><span>Ele reconhece você pelo celular do seu cadastro e já mostra os avisos do dia.</span></div></div>
            <div class="ma-step"><i>3</i><div><b>Peça do seu jeito</b><span>Escreva e mande fotos, como falaria com um assistente.</span></div></div>
        </div>
    </div>

    <div style="display:flex;flex-direction:column;gap:12px;">
        <p class="ma-h2">O que ele faz</p>
        <div class="ma-grid">
            @foreach($areas as [$name, $color, $icon, $desc, $msgs])
                <div class="ma-area" style="--c: {{ $color }};">
                    <div class="ma-area-top">
                        <span class="ma-area-ico"><svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.1" d="{{ $icon }}"/></svg></span>
                        <p class="ma-area-name">{{ $name }}</p>
                    </div>
                    <p class="ma-area-desc">{{ $desc }}</p>
                    @foreach($msgs as $msg)
                        <button type="button" class="ma-msg" data-ac-example="{{ $msg }}" title="Usar no chat">{{ $msg }}</button>
                    @endforeach
                </div>
            @endforeach
        </div>
    </div>

    <div class="ma-notes">
        <p class="ma-h2" style="margin-bottom:2px;">Bom saber</p>
        <p>✅ <b>Ele confirma antes de gravar.</b> Cadastro, medidas, baixa de pagamento e exclusões só acontecem depois do seu "sim" ou do botão Confirmar.</p>
        <p>📝 <b>Treino e dieta da IA chegam como rascunho.</b> Você pede ajustes e só depois aprova.</p>
        <p>⚡ <b>O limite de IA é o mesmo do painel</b> ({{ $ai['daily_limit'] }} por dia e {{ $ai['weekly_limit'] }} por semana). Cadastros, medidas e financeiro não contam.</p>
        <p>🔒 <b>Ele só fala com você.</b> Não manda mensagem para os seus alunos.</p>
    </div>
</div>
@endsection
