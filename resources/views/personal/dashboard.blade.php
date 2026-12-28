@extends('layouts.app')

@section('theme', 'light')

@section('content')
<div style="padding-top:24px;display:flex;flex-direction:column;gap:24px;">
    {{-- Boas-vindas logo após a compra (ou enquanto não há alunos): apresentar o assessor no WhatsApp --}}
    @if(config('services.assistant.whatsapp_number') && (session('apex_welcome') || (($totalStudents ?? 1) === 0)))
    <div style="border:1px solid rgba(37,211,102,.35);background:rgba(37,211,102,.07);border-radius:16px;padding:20px 24px;">
        <p style="font-size:18px;font-weight:800;color:#0b0b12;">Seu assessor Apex já está esperando</p>
        <p style="margin-top:4px;font-size:14px;color:#55556a;">Cadastre alunos, faça avaliações com fotos e monte treinos e dietas conversando pelo WhatsApp. Ele reconhece você pelo celular informado no cadastro.</p>
        <div style="margin-top:16px;display:flex;flex-wrap:wrap;align-items:center;gap:16px;">
            <x-apex-whatsapp-button size="lg" />
            <a href="{{ route('personal.assessor') }}" style="font-size:14px;font-weight:700;color:#16a34a;">Veja tudo o que ele faz →</a>
        </div>
    </div>
    @endif

    {{-- Boas-vindas --}}
    <div class="apx-hero apx-hero-search">
        <div style="display:flex;flex-wrap:wrap;gap:24px;align-items:center;justify-content:space-between;">
            <div style="max-width:640px;">
                <span class="apx-eyebrow">Painel do personal</span>
                <h1 style="margin-top:8px;font-size:30px;font-weight:800;letter-spacing:-.02em;">Olá, {{ auth()->user()->name }}!</h1>
                <p style="margin-top:10px;font-size:14px;color:#b9b9cc;line-height:1.6;">
                    Acompanhe os alunos que precisam de atenção e acesse as ações principais sem sair da tela inicial.
                </p>
                @include('personal.partials.student-quick-search')
                @php
                    $aiQuota = app(\App\Services\AiQuotaService::class)->status(auth()->user());
                    $aiMeters = [
                        ['IA hoje', $aiQuota['used_today'], $aiQuota['daily_limit'], 'Renova à meia-noite'],
                        ['IA na semana', $aiQuota['used_this_week'], $aiQuota['weekly_limit'], 'Renova na segunda-feira'],
                    ];
                @endphp
                <div class="apx-ai-meters">
                    @foreach($aiMeters as [$label, $used, $limit, $hint])
                        @php
                            $pct = $limit > 0 ? min(100, round($used / $limit * 100)) : 0;
                            $level = $used >= $limit ? 'is-full' : ($pct >= 80 ? 'is-high' : '');
                        @endphp
                        <div class="apx-ai-meter {{ $level }}" title="{{ $hint }}">
                            <div style="display:flex;align-items:baseline;justify-content:space-between;gap:10px;">
                                <span class="apx-ai-label">
                                    <svg width="13" height="13" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                                    {{ $label }}
                                </span>
                                <span class="apx-ai-count"><strong>{{ $used }}</strong>/{{ $limit }}</span>
                            </div>
                            <div class="apx-ai-track"><div class="apx-ai-fill" style="width:{{ $pct }}%;"></div></div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div style="display:flex;flex-direction:column;gap:12px;">
            <div style="display:flex;flex-wrap:wrap;gap:12px;">
                <a href="{{ route('personal.students.create') }}" class="apx-btn apx-btn-primary">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
                    Novo aluno
                </a>
                <a href="{{ route('personal.ai-assessment.index') }}" class="apx-btn apx-btn-ghost">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                    Avaliação com IA
                </a>
            </div>
            {{-- Assessor Apex no WhatsApp (só aparece com APEX_WHATSAPP_NUMBER configurado) --}}
            <x-apex-whatsapp-button />
            </div>
        </div>
    </div>

    @include('personal.partials.news-card')

    @include('personal.partials.revenue-card', ['revenue' => $revenue])

    {{-- Números do dia --}}
    <div class="apx-stats">
        <a href="{{ route('personal.students.index') }}" class="apx-stat">
            <div class="apx-stat-top">
                <p class="apx-stat-label">Total de alunos</p>
                <span class="apx-chip c-cyan"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg></span>
            </div>
            <p class="apx-stat-value">{{ $totalStudents }}</p>
            <p class="apx-stat-sub">{{ $newThisMonth }} {{ $newThisMonth === 1 ? 'novo' : 'novos' }} neste mês</p>
        </a>

        <a href="{{ route('personal.students.index') }}" class="apx-stat">
            <div class="apx-stat-top">
                <p class="apx-stat-label">Alunos ativos</p>
                <span class="apx-chip c-blue"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg></span>
            </div>
            <p class="apx-stat-value">{{ $activeStudents }}</p>
            <p class="apx-stat-sub">{{ $blockedStudents }} bloqueados · {{ $inactiveStudents }} inativos</p>
        </a>

        <a href="{{ route('personal.assessments.pending', ['type' => 'overdue']) }}" class="apx-stat">
            <div class="apx-stat-top">
                <p class="apx-stat-label">Avaliações em atraso</p>
                <span class="apx-chip c-amber"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></span>
            </div>
            <p class="apx-stat-value v-amber">{{ $pendingAssessmentsCount }}</p>
            <p class="apx-stat-sub">Avaliações vencidas</p>
        </a>

        <a href="{{ route('personal.financial.payments', ['tab' => 'overdue']) }}" class="apx-stat">
            <div class="apx-stat-top">
                <p class="apx-stat-label">Pagamentos atrasados</p>
                <span class="apx-chip c-rose"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg></span>
            </div>
            <p class="apx-stat-value {{ $overduePaymentsCount > 0 ? 'v-rose' : '' }}">{{ $overduePaymentsCount }}</p>
            <p class="apx-stat-sub">
                @if($overduePaymentsCount > 0)
                    R$ {{ number_format($overduePaymentsTotal, 2, ',', '.') }} em aberto
                @else
                    Nenhum nos últimos 5 dias
                @endif
            </p>
        </a>

        <a href="{{ route('personal.assessments.pending', ['type' => 'missing']) }}" class="apx-stat">
            <div class="apx-stat-top">
                <p class="apx-stat-label">Sem avaliação</p>
                <span class="apx-chip c-violet"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg></span>
            </div>
            <p class="apx-stat-value v-violet">{{ $studentsWithoutAssessmentCount }}</p>
            <p class="apx-stat-sub">Alunos sem primeira medição</p>
        </a>

        @php $nextToday = $agendaToday->first(fn ($e) => $e->starts_at->isFuture()); @endphp
        <a href="{{ route('personal.agenda.index') }}" class="apx-stat">
            <div class="apx-stat-top">
                <p class="apx-stat-label">Agenda de hoje</p>
                <span class="apx-chip c-blue"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg></span>
            </div>
            <p class="apx-stat-value">{{ $agendaToday->count() }}</p>
            <p class="apx-stat-sub" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">
                @if($nextToday)
                    Próximo: {{ $nextToday->starts_at->format('H:i') }} · {{ $nextToday->personLabel() ?? $nextToday->typeLabel() }}
                @elseif($agendaToday->isNotEmpty())
                    Nada mais por hoje
                @else
                    Nada marcado hoje
                @endif
            </p>
        </a>
    </div>

    <div class="apx-home-grid">
    {{-- Próximos compromissos da agenda --}}
    <section class="apx-card">
        <div class="apx-card-head">
            <h2 class="apx-card-title">
                <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                Próximos compromissos
            </h2>
            <a href="{{ route('personal.agenda.index') }}" class="apx-more">Abrir agenda &rarr;</a>
        </div>
        @forelse($agendaNext as $event)
            <a href="{{ route('personal.agenda.index') }}" class="apx-row">
                <div style="display:flex;align-items:center;gap:14px;min-width:0;">
                    <div style="width:52px;flex-shrink:0;text-align:center;line-height:1.15;">
                        <p style="font-size:11px;font-weight:800;text-transform:uppercase;color:{{ $event->starts_at->isToday() ? '#7c3aed' : '#8a8aa0' }};">
                            {{ $event->starts_at->isToday() ? 'Hoje' : ($event->starts_at->isTomorrow() ? 'Amanhã' : $event->starts_at->format('d/m')) }}
                        </p>
                        <p style="font-size:16px;font-weight:800;color:#0b0b12;">{{ $event->starts_at->format('H:i') }}</p>
                    </div>
                    <div style="min-width:0;">
                        <p class="apx-row-name" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $event->title }}</p>
                        <p class="apx-row-sub">{{ $event->typeLabel() }}@if($event->notes) · {{ \Illuminate\Support\Str::limit($event->notes, 40) }}@endif</p>
                    </div>
                </div>
            </a>
        @empty
            <div style="padding:28px 22px;text-align:center;">
                <p style="font-size:14px;font-weight:700;color:#0b0b12;">Nenhum compromisso marcado</p>
                <p style="margin-top:6px;font-size:13px;color:#8a8aa0;">Mande no WhatsApp: "Apex, anota a avaliação do Pedro terça às 08:00".</p>
            </div>
        @endforelse
    </section>

    @if($students->isNotEmpty())
        @include('personal.partials.today-workouts', ['todayWorkouts' => $todayWorkouts])
        @include('personal.partials.inactive-students', ['inactive' => $inactive])
    @endif

    @if($students->isEmpty())
        <section class="apx-card" style="padding:48px 24px;text-align:center;border-style:dashed;">
            <div style="margin:0 auto 16px;width:64px;height:64px;border-radius:50%;display:flex;align-items:center;justify-content:center;background:rgba(139,92,246,.1);color:#7c3aed;">
                <svg width="30" height="30" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            </div>
            <h2 style="font-size:20px;font-weight:800;color:#0b0b12;">Você ainda não tem alunos cadastrados</h2>
            <p style="margin:8px auto 0;max-width:520px;font-size:14px;color:#6b6b80;">
                Comece criando seu primeiro aluno para liberar evolução, avaliações e planejamento de treino.
            </p>
            <a href="{{ route('personal.students.create') }}" class="apx-btn apx-btn-primary" style="margin-top:24px;">Cadastrar primeiro aluno</a>
        </section>
    @else
        <section class="apx-card">
            <div class="apx-card-head">
                <h2 class="apx-card-title">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"/></svg>
                    Últimos alunos
                </h2>
                <a href="{{ route('personal.students.index') }}" class="apx-more">Ver todos &rarr;</a>
            </div>
            <div>
                @foreach($students->sortByDesc('created_at')->take(5) as $student)
                    <a href="{{ route('personal.students.show', $student) }}" class="apx-row">
                        <div style="display:flex;align-items:center;gap:14px;min-width:0;">
                            @if($student->profile_photo_url)
                                <img src="{{ $student->profile_photo_url }}" alt="Foto de {{ $student->name }}" style="width:40px;height:40px;border-radius:50%;object-fit:cover;border:1px solid #ececf3;">
                            @else
                                <div class="apx-user-initial" style="width:40px;height:40px;">{{ mb_substr($student->name, 0, 1) }}</div>
                            @endif
                            <div style="min-width:0;">
                                <p class="apx-row-name" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $student->name }}</p>
                                <p class="apx-row-sub">Cadastro em {{ $student->created_at ? $student->created_at->format('d/m/Y') : '-' }}</p>
                            </div>
                        </div>
                        @php $st = $studentStatuses[$student->id]; @endphp
                        <span class="apx-pill apx-pill-{{ $st['status'] }}">{{ $st['status'] === 'ativo' ? 'Ativo' : $st['label'] }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
    </div>
</div>
@endsection

@push('scripts')
@if(session('pixel_purchase'))
<script>
    if (typeof fbq !== 'undefined') {
        fbq('track', 'Purchase', {
            value: {{ session('pixel_purchase')['value'] }},
            currency: 'BRL',
            content_name: '{{ addslashes(session("pixel_purchase")["plan"]) }}'
        });
    }
</script>
@endif
@endpush
