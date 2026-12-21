@extends('layouts.app')

@section('theme', 'light')

@section('content')
@php
    $startTab = in_array(request('aba'), ['ativo', 'bloqueado', 'inativo']) ? request('aba') : 'ativo';
    $tabs = [
        'ativo' => 'Ativos',
        'bloqueado' => 'Bloqueados',
        'inativo' => 'Inativos',
    ];
@endphp
<div style="padding-top:24px;display:flex;flex-direction:column;gap:20px;" x-data="{ search: '', tab: '{{ $startTab }}' }">
    <div style="display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:16px;">
        <div style="max-width:680px;">
            <span class="apx-eyebrow">Alunos</span>
            <h1 style="margin-top:6px;font-size:28px;font-weight:800;color:#0b0b12;letter-spacing:-.02em;">Meus alunos</h1>
            <p style="margin-top:6px;font-size:14px;color:#6b6b80;">
                Ativos são os que estão com o pagamento em dia. Quem vence e não paga é bloqueado no dia seguinte
                e, no {{ \App\Models\StudentPlan::INACTIVE_FROM_DAY }}º dia sem pagamento, vai para inativos. Lançou o pagamento, ele volta para ativos.
            </p>
        </div>
        <div style="display:flex;flex-wrap:wrap;gap:10px;">
            @include('personal.students._signup_link')
            <a href="{{ route('personal.students.create') }}" class="apx-btn apx-btn-primary">
                <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"/></svg>
                Novo aluno
            </a>
        </div>
    </div>

    <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;">
        <div class="apx-tabs" role="tablist">
            @foreach($tabs as $key => $name)
                <button type="button" role="tab" class="apx-tab t-{{ $key }}" :class="tab === '{{ $key }}' && 'is-on'" @click="tab = '{{ $key }}'">
                    {{ $name }} <span class="apx-count">{{ $counts[$key] }}</span>
                </button>
            @endforeach
        </div>
        <label class="apx-search">
            <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
            <input type="text" x-model="search" placeholder="Buscar aluno por nome..." aria-label="Buscar aluno por nome">
        </label>
    </div>

    <div class="apx-students">
        @foreach($students as $student)
            @php
                $st = $statuses[$student->id];
                $last = $student->measurements->first();
                $phone = \App\Support\BrazilPhone::whatsapp($student->phone);
            @endphp
            <div class="apx-student is-{{ $st['status'] }}"
                 x-show="(search === '' ? tab === '{{ $st['status'] }}' : true) && {{ json_encode(mb_strtolower($student->name)) }}.includes(search.toLowerCase())">
                <div class="apx-student-body">
                    <div style="display:flex;align-items:flex-start;gap:12px;">
                        @if($student->profile_photo_url)
                            <img src="{{ $student->profile_photo_url }}" alt="Foto de {{ $student->name }}" style="width:52px;height:52px;border-radius:50%;object-fit:cover;flex-shrink:0;border:1px solid #ececf3;">
                        @else
                            <div class="apx-user-initial" style="width:52px;height:52px;font-size:20px;">{{ mb_substr($student->name, 0, 1) }}</div>
                        @endif
                        <div style="min-width:0;flex:1;">
                            <a href="{{ route('personal.students.show', $student) }}" class="apx-row-name" style="display:block;font-size:15px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $student->name }}</a>
                            <p class="apx-row-sub" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $student->email ?? 'Sem e-mail' }}</p>
                            <span class="apx-pill apx-pill-{{ $st['status'] }}" style="margin-top:6px;font-size:11px;padding:2px 9px;">{{ $st['label'] }}</span>
                        </div>
                    </div>

                    <div class="apx-student-info pay">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        {{ $st['detail'] }}
                    </div>
                    <div class="apx-student-info">
                        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                        @if($last)
                            <span style="{{ $last->date->diffInDays(now()) > ($student->assessment_frequency ?? 30) ? 'color:#d97706;font-weight:700;' : '' }}">Última avaliação: {{ $last->date->format('d/m/Y') }}</span>
                        @else
                            <span style="color:#8a8aa0;font-style:italic;">Sem avaliações</span>
                        @endif
                    </div>
                </div>

                <div class="apx-student-foot">
                    <a href="{{ route('personal.students.show', $student) }}" class="apx-more">Ver perfil &rarr;</a>
                    <div style="display:flex;align-items:center;gap:4px;">
                        @if($st['status'] !== 'ativo' && $st['has_plan'])
                            <a href="{{ route('personal.financial.payments', ['tab' => 'overdue', 'search' => $student->name]) }}" class="apx-btn-soft" style="padding:6px 10px;font-size:12px;" title="Ver cobrança e dar baixa">Dar baixa</a>
                        @endif
                        @if($phone)
                            <a href="https://wa.me/{{ $phone }}" target="_blank" rel="noopener" title="WhatsApp" style="padding:8px;border-radius:9px;color:#16a34a;display:flex;">
                                <svg width="20" height="20" fill="currentColor" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
                            </a>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    @foreach($tabs as $key => $name)
        @if($counts[$key] === 0)
            <div x-show="search === '' && tab === '{{ $key }}'" x-cloak class="apx-card" style="padding:40px 24px;text-align:center;border-style:dashed;">
                @if($students->isEmpty())
                    <p style="font-size:16px;font-weight:800;color:#0b0b12;">Você ainda não tem alunos cadastrados</p>
                    <a href="{{ route('personal.students.create') }}" class="apx-btn apx-btn-primary" style="margin-top:18px;">Cadastrar primeiro aluno</a>
                @else
                    <p style="font-size:15px;font-weight:700;color:#0b0b12;">Nenhum aluno {{ $key }}</p>
                    <p style="margin-top:6px;font-size:13px;color:#8a8aa0;">
                        {{ $key === 'bloqueado' ? 'Todo mundo que venceu já pagou.' : ($key === 'inativo' ? 'Nenhum aluno parado.' : 'Confira as abas de bloqueados e inativos.') }}
                    </p>
                @endif
            </div>
        @endif
    @endforeach
</div>
@endsection
