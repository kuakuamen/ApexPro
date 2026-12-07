{{-- Alunos ativos sem treinar (5+ dias). Parâmetro: $inactive (InactiveStudents::for). --}}
@php $me = auth()->user(); @endphp
<section class="apx-card">
    <div class="apx-card-head">
        <h2 class="apx-card-title">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
            Alunos sem treinar
        </h2>
        <form method="POST" action="{{ route('personal.inactivity-alert') }}" style="display:flex;align-items:center;gap:8px;">
            @csrf
            <input type="hidden" name="on" value="{{ $me->inactivity_alert ? 0 : 1 }}">
            <button type="submit" title="Aviso no seu WhatsApp quando um aluno ativo fica 5 e 10 dias sem treinar"
                    style="font-size:12px;font-weight:700;border-radius:99px;padding:5px 11px;border:1px solid {{ $me->inactivity_alert ? '#bbf7d0' : '#e4e4ee' }};background:{{ $me->inactivity_alert ? '#f0fdf4' : '#fafafd' }};color:{{ $me->inactivity_alert ? '#15803d' : '#6b6b80' }};">
                {{ $me->inactivity_alert ? '🔔 Aviso no WhatsApp ligado' : '🔕 Aviso no WhatsApp desligado' }}
            </button>
        </form>
    </div>
    <div>
        @forelse($inactive->take(6) as $r)
            <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;padding:12px 22px;border-bottom:1px solid #f5f5f9;">
                <div style="min-width:0;">
                    <p class="apx-row-name" style="white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $r['student']->name }}</p>
                    <p class="apx-row-sub" style="color:{{ $r['days'] >= 10 ? '#e11d48' : '#b45309' }};font-weight:600;">
                        {{ $r['days'] }} dias sem treinar{{ $r['last'] ? ' · último treino ' . $r['last']->format('d/m') : ' · ainda não treinou' }}
                    </p>
                </div>
                <a href="{{ \App\Support\BillingDigest::link('a', $r['link_id']) }}" target="_blank" rel="noopener" class="apx-btn apx-btn-soft" style="white-space:nowrap;font-size:13px;">Chamar no WhatsApp</a>
            </div>
        @empty
            <div style="padding:24px 22px;text-align:center;">
                <p style="font-size:14px;font-weight:700;color:#0b0b12;">Todo mundo treinando 💪</p>
                <p style="margin-top:6px;font-size:13px;color:#8a8aa0;">Aqui aparece o aluno ativo que ficar {{ \App\Support\InactiveStudents::MIN_DAYS }} dias ou mais sem treinar.</p>
            </div>
        @endforelse
        @if($inactive->count() > 6)
            <p style="padding:10px 22px;font-size:13px;color:#6b6b80;">e mais {{ $inactive->count() - 6 }} aluno(s) parados há {{ \App\Support\InactiveStudents::MIN_DAYS }}+ dias.</p>
        @endif
    </div>
</section>
