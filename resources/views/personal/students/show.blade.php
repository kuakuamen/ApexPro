@extends('layouts.app')
@section('theme', 'light')

@section('content')
<style>
    /* Perfil do aluno no tema claro: troca as cores escuras do Tailwind só nesta página.
       Fotos em tela cheia (.stu-dark) continuam escuras. */
    .stu-lt { color: #14141c; }

    /* Janela "Detalhes da Avaliação" no visual do ApexPro */
    #mdModal .md-panel { background: #fff !important; border: 1px solid #ececf3 !important; border-radius: 24px !important; box-shadow: 0 30px 80px rgba(11, 11, 18, .3) !important; }
    #mdModal > div > .fixed.inset-0 { background: rgba(11, 11, 18, .6) !important; backdrop-filter: blur(3px); }
    #mdModal .md-panel > div > .h-12.w-12 { width: 56px; height: 56px; border: 0; background: linear-gradient(135deg, #22d3ee, #6366f1 50%, #a855f7); box-shadow: 0 10px 24px rgba(99, 102, 241, .35); }
    #mdModal .md-panel > div > .h-12.w-12 svg { color: #fff !important; }
    #mdModal #modal-title { color: #0b0b12 !important; font-size: 21px; font-weight: 900; letter-spacing: -.01em; }
    #mdModal h4 { color: #6d28d9 !important; font-size: 14px !important; font-weight: 900 !important; border-color: #ececf3 !important; }
    #mdModal h5 { color: #6d28d9 !important; font-weight: 900 !important; }
    #mdModal .text-stone-400 { color: #77728a !important; }
    #mdModal :is(.text-stone-100, .text-stone-200) { color: #0b0b12 !important; }
    #mdModal .text-stone-300 { color: #3b3b4f !important; }
    #mdModal .font-mono { font-family: inherit !important; font-weight: 800 !important; }
    #mdModal .text-teal-200 { color: #7c3aed !important; font-size: 15px; font-weight: 900 !important; }
    #mdModal [class*="rounded-lg"][class*="border-zinc-700"] { background: #f7f7fb !important; border-color: #ececf3 !important; border-radius: 14px !important; }
    #mdModal table { border-radius: 14px; overflow: hidden; border: 1px solid #ececf3; border-collapse: separate; border-spacing: 0; }
    #mdModal thead tr { background: linear-gradient(135deg, #6366f1, #a855f7) !important; }
    #mdModal thead th { color: #fff !important; border-color: rgba(255, 255, 255, .18) !important; }
    #mdModal tbody tr { background: #fff !important; }
    #mdModal tbody tr:nth-child(even) { background: #f7f7fb !important; }
    #mdModal tbody td { border-color: #ececf3 !important; color: #3b3b4f !important; }
    #mdModal tbody td:first-child { color: #0b0b12 !important; font-weight: 800 !important; }
    #mdModal .md-panel > .mt-5 button { background: linear-gradient(135deg, #22d3ee, #6366f1 50%, #a855f7) !important; color: #fff !important; border: 0 !important; border-radius: 999px !important; height: 46px; align-items: center; font-weight: 800 !important; box-shadow: 0 10px 24px rgba(99, 102, 241, .3); }
    .stu-lt .text-white:not(:is([class*="bg-black"],[class*="bg-indigo-5"],[class*="bg-indigo-6"],[class*="bg-indigo-7"],[class*="bg-gradient"],[class*="bg-red-5"],[class*="bg-red-6"],[class*="bg-green-5"],[class*="bg-green-6"],[class*="bg-emerald-5"],[class*="bg-emerald-6"],[class*="bg-purple-6"],[style*="gradient"]), :is([class*="bg-gradient"],[style*="gradient"],[class*="bg-indigo-6"]) *, .stu-dark *) { color: #14141c; }
    .stu-lt :is(.text-gray-200,.text-gray-300,.text-slate-300):not(.stu-dark *) { color: #3b3b4f; }
    .stu-lt .text-gray-400:not(.stu-dark *) { color: #6b6b80; }
    .stu-lt :is(.text-gray-500,.text-gray-600,.text-gray-700):not(.stu-dark *) { color: #9a9ab0; }
    .stu-lt :is(.text-indigo-400,.text-indigo-300):not(.stu-dark *) { color: #6d28d9; }
    .stu-lt :is(.text-purple-400,.text-purple-300):not(.stu-dark *) { color: #7c3aed; }
    .stu-lt :is(.text-teal-300,.text-teal-200):not(.stu-dark *) { color: #0f766e; }
    .stu-lt :is(.text-green-400,.text-emerald-400,.text-emerald-300,.text-green-500\/70) { color: #059669; }
    .stu-lt :is(.text-red-400,.text-red-500\/70,.text-rose-300) { color: #e11d48; }
    .stu-lt :is(.text-yellow-400,.text-amber-300) { color: #b45309; }
    .stu-lt :is(.text-orange-300,.text-orange-400) { color: #c2410c; }

    .stu-lt :is(.bg-gray-800\/50,.bg-gray-800\/40,.bg-gray-800,.bg-zinc-900,.bg-zinc-950,.bg-gray-900\/95):not(.stu-dark *, .stu-dark) { background-color: #fff; }
    .stu-lt :is(.bg-gray-800\/30,.bg-gray-800\/20,.bg-zinc-800\/50,.bg-zinc-800\/60,.bg-zinc-800\/40,.bg-zinc-800\/20,.bg-zinc-800,.bg-gray-700\/30,.bg-gray-700\/50):not(.stu-dark *) { background-color: #f7f7fb; }
    .stu-lt :is(.bg-gray-900,.bg-gray-700):not(.stu-dark *) { background-color: #fff; }
    .stu-lt :is(.bg-gray-600,.bg-zinc-700,.bg-gray-600\/20):not(.stu-dark *) { background-color: #eef0f5; }
    .stu-lt :is(.bg-teal-950\/30,.bg-teal-900\/30) { background-color: #f0fdfa; }
    .stu-lt .border-teal-800\/40 { border-color: #99f6e4; }
    .stu-lt :is(.border-gray-700,.border-gray-600,.border-gray-800,.border-zinc-700,.border-zinc-700\/60,.border-zinc-700\/50,.border-zinc-600,.border-gray-700\/50,.border-gray-600\/30,.border-white\/10):not(.stu-dark *) { border-color: #ececf3; }
    .stu-lt :is(.divide-gray-700,.divide-gray-700\/50):not(.stu-dark *) > :not([hidden]) ~ :not([hidden]) { border-color: #ececf3; }
    .stu-lt :is(.shadow-xl,.shadow-2xl,.shadow-lg):not(.stu-dark *) { box-shadow: 0 1px 2px rgba(20,20,40,.04), 0 10px 30px -18px rgba(20,20,40,.18); }
    .stu-lt .ring-gray-800\/50 { --tw-ring-color: #fff; }
    .stu-lt .backdrop-blur-md:not(.stu-dark *) { backdrop-filter: none; }
    .stu-lt :is(input,select,textarea):is(.bg-gray-900,.bg-gray-700):not(.stu-dark *) { color: #14141c; border-color: #e2e2ea; }

    .stu-lt :is(.hover\:bg-gray-700,.hover\:bg-gray-700\/30,.hover\:bg-gray-700\/50,.hover\:bg-gray-700\/20,.hover\:bg-zinc-800,.hover\:bg-zinc-700,.hover\:bg-zinc-600,.hover\:bg-zinc-800\/50,.hover\:bg-zinc-700\/80):not(.stu-dark *):hover { background-color: #f3f0ff; }
    .stu-lt .hover\:text-white:not(.stu-dark *):not([class*="bg-black"]):hover { color: #6d28d9; }
    .stu-lt .hover\:text-gray-300:not(.stu-dark *):hover { color: #3b3b4f; }
    .stu-lt :is(.hover\:border-gray-600,.hover\:border-gray-500):not(.stu-dark *):hover { border-color: #d4d4de; }
    .stu-lt .hover\:bg-indigo-600:hover { background-color: #7c3aed; color: #fff; }

    /* botões principais no degradê do ApexPro */
    .stu-lt .bg-gradient-to-r.from-indigo-600 { background-image: linear-gradient(135deg, #22d3ee, #a855f7); box-shadow: 0 8px 20px -10px rgba(139,92,246,.6); }
    .stu-lt .bg-gradient-to-br.from-indigo-500 { background-image: linear-gradient(135deg, #22d3ee, #a855f7); }
    .stu-lt .bg-indigo-600:not(.stu-dark *) { background-color: #8b5cf6; }
    .stu-lt .hover\:bg-indigo-700:hover { background-color: #7c3aed; }
    .stu-lt .border-indigo-500 { border-color: #8b5cf6; }
    .stu-lt .border-purple-500 { border-color: #a855f7; }
    .stu-lt .bg-purple-600\/30 { background-color: #f3e8ff; }
    .stu-lt .bg-indigo-500\/10, .stu-lt .group:hover .group-hover\:bg-indigo-500\/10 { background-color: #f5f3ff; }
</style>

@php
    $planFields = ['plan_id', 'plan_price', 'plan_start', 'plan_paid', 'plan_method', 'plan_next_due', 'plan_reason'];
    $saleFieldsTab = ['service_id', 'service_price', 'service_date', 'service_paid', 'service_method', 'sale_plan_id', 'sale_price', 'sale_start', 'sale_paid', 'sale_method', 'sale_reason'];
    $initialTab = $errors->hasAny($planFields) ? 'plan' : ($errors->hasAny($saleFieldsTab) ? 'sales' : ($errors->hasAny(['doc_file', 'doc_kind', 'doc_title', 'doc_date', 'doc_notes']) ? 'documents' : ($errors->hasAny(['ph_photos', 'ph_photos.*', 'ph_date', 'ph_weight', 'ph_note']) ? 'photos' : (['cargas' => 'loads', 'dietas' => 'diets', 'avaliacoes' => 'measurements', 'evolucao' => 'evolution', 'plano' => 'plan', 'comparativo' => 'comparison', 'treinos' => 'workouts', 'vendas' => 'sales', 'financeiro' => 'finance', 'exames' => 'documents', 'fotos' => 'photos'][request('aba')] ?? 'overview'))));
    $photosNew = \App\Models\PhotoCheckin::where('student_id', $student->id)->where('personal_id', auth()->id())->where('sent_by', 'aluno')->whereNull('seen_at')->count();
@endphp
<div class="stu-lt" x-data="{ activeTab: @js($initialTab), showResetPassword: false, showDelete: @js($errors->has('confirm')), deleteText: '' }"
     x-init="$watch('activeTab', v => { const u = new URL(location.href); const m = { loads: 'cargas', diets: 'dietas', measurements: 'avaliacoes', evolution: 'evolucao', plan: 'plano', comparison: 'comparativo', workouts: 'treinos', sales: 'vendas', finance: 'financeiro', documents: 'exames', photos: 'fotos' }; if (m[v]) u.searchParams.set('aba', m[v]); else { u.searchParams.delete('aba'); u.searchParams.delete('de'); u.searchParams.delete('ate'); } history.replaceState(null, '', u); })">
    
    <!-- Cabeçalho do Perfil -->
    <div class="bg-gray-800/50 backdrop-blur-md border border-gray-700 rounded-2xl shadow-xl mb-8 relative z-50">
        <div class="p-6 sm:p-8 md:flex md:items-start md:justify-between gap-6">
            <div class="flex items-center gap-6">
                <!-- Avatar -->
                <div class="relative flex-shrink-0">
                    <form action="{{ route('personal.students.photo', $student) }}" method="POST" enctype="multipart/form-data" id="student-photo-form" class="contents">
                        @csrf
                        @method('PATCH')
                        <input type="file" name="profile_photo" id="student-profile-photo-input" accept="image/*" class="hidden">
                    </form>

                    @if($student->profile_photo_url)
                        <img src="{{ $student->profile_photo_url }}" alt="Foto de perfil de {{ $student->name }}" class="h-20 w-20 sm:h-24 sm:w-24 rounded-full object-cover shadow-2xl ring-4 ring-gray-800/50">
                    @else
                        <div class="h-20 w-20 sm:h-24 sm:w-24 rounded-full bg-gradient-to-br from-indigo-500 to-purple-600 flex items-center justify-center text-white font-bold text-3xl sm:text-4xl shadow-2xl ring-4 ring-gray-800/50">
                            {{ substr($student->name, 0, 1) }}
                        </div>
                    @endif

                    <button type="button" id="student-photo-trigger" class="absolute -top-1 -right-1 inline-flex h-9 w-9 items-center justify-center rounded-full border border-indigo-400/30 bg-gray-900/95 text-indigo-300 shadow-lg transition hover:border-indigo-300 hover:text-white hover:bg-indigo-600" title="Alterar foto do aluno">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15.232 5.232l3.536 3.536M9 13l6.768-6.768a2.5 2.5 0 113.536 3.536L12.536 16.536A4 4 0 019.707 17.707L6 19l1.293-3.707A4 4 0 018.464 12.536z"></path></svg>
                    </button>
                    <div class="absolute bottom-1 right-1">
                        <span class="flex h-4 w-4 sm:h-5 sm:w-5 relative">
                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full opacity-75 {{ $student->is_active ? 'bg-green-400' : 'bg-red-400' }}"></span>
                            <span class="relative inline-flex rounded-full h-full w-full border-2 border-gray-800 {{ $student->is_active ? 'bg-green-500' : 'bg-red-500' }}"></span>
                        </span>
                    </div>
                </div>
                
                <!-- Info -->
                <div>
                    <h1 class="text-2xl sm:text-3xl font-bold text-white tracking-tight">{{ $student->name }}</h1>
                    <div class="mt-2 flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-3 text-sm text-gray-400">
                        <span class="flex items-center gap-1.5">
                            <svg class="h-4 w-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path></svg>
                            {{ $student->email }}
                        </span>
                        @if($student->phone)
                            <span class="hidden sm:inline text-gray-700">|</span>
                            <a href="https://wa.me/{{ preg_replace('/[^0-9]/', '', $student->phone) }}" target="_blank" class="flex items-center gap-1.5 hover:text-green-400 transition-colors">
                                <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24"><path d="M.057 24l1.687-6.163c-1.041-1.804-1.588-3.849-1.587-5.946.003-6.556 5.338-11.891 11.893-11.891 3.181.001 6.167 1.24 8.413 3.488 2.245 2.248 3.481 5.236 3.48 8.414-.003 6.557-5.338 11.892-11.893 11.892-1.99-.001-3.951-.5-5.688-1.448l-6.305 1.654zm6.597-3.807c1.676.995 3.276 1.591 5.392 1.592 5.448 0 9.886-4.434 9.889-9.885.002-5.462-4.415-9.89-9.881-9.892-5.452 0-9.887 4.434-9.889 9.884-.001 2.225.651 3.891 1.746 5.634l-.999 3.648 3.742-.981zm11.387-5.464c-.074-.124-.272-.198-.57-.347-.297-.149-1.758-.868-2.031-.967-.272-.099-.47-.149-.669.149-.198.297-.768.967-.941 1.165-.173.198-.347.223-.644.074-.297-.149-1.255-.462-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.297-.347.446-.521.151-.172.2-.296.3-.495.099-.198.05-.372-.025-.521-.075-.148-.669-1.611-.916-2.206-.242-.579-.487-.501-.669-.51l-.57-.01c-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.095 3.2 5.076 4.487.709.306 1.263.489 1.694.626.712.226 1.36.194 1.872.118.571-.085 1.758-.719 2.006-1.413.248-.695.248-1.29.173-1.414z"/></svg>
                                {{ preg_replace('/(\d{2})(\d{5})(\d{4})/', '($1) $2-$3', $student->phone) }}
                            </a>
                        @endif
                    </div>
                    <div class="mt-4">
                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $student->is_active ? 'bg-green-500/10 text-green-400 border border-green-500/20' : 'bg-red-500/10 text-red-400 border border-red-500/20' }}">
                            {{ $student->is_active ? 'Acesso Ativo' : 'Acesso Bloqueado' }}
                        </span>
                    </div>
                </div>
            </div>

            <!-- Botões de Ação -->
            <div class="mt-8 md:mt-0 flex flex-wrap items-center gap-3 w-full md:w-auto" x-data="{ openActions: false }">
                <a href="{{ route('personal.measurements.create', $student) }}" class="w-full sm:w-auto justify-center inline-flex items-center px-5 py-2.5 rounded-xl bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-500 hover:to-purple-500 text-white text-sm font-semibold shadow-lg shadow-indigo-500/20 transition-all hover:-translate-y-0.5">
                    <svg class="-ml-1 mr-2 h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6v6m0 0v6m0-6h6m-6 0H6"></path></svg>
                    Nova Avaliação
                </a>
                
                <a href="{{ route('workouts.create') }}?student_id={{ $student->id }}" class="flex-1 sm:flex-none justify-center inline-flex items-center px-4 py-2.5 rounded-xl border border-gray-600 hover:border-indigo-500 text-gray-300 hover:text-white bg-gray-800/50 hover:bg-gray-700/50 text-sm font-medium transition-all">
                    <svg class="mr-2 h-5 w-5 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10"></path></svg>
                    Criar Treino
                </a>

                <!-- Dropdown Menu -->
                <div class="relative flex-shrink-0 z-50">
                    <button @click="openActions = !openActions" @click.away="openActions = false" class="inline-flex items-center justify-center h-10 w-10 rounded-xl border border-gray-600 hover:border-gray-500 text-gray-400 hover:text-white bg-gray-800/50 hover:bg-gray-700/50 transition-all">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 5v.01M12 12v.01M12 19v.01M12 6a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2zm0 7a1 1 0 110-2 1 1 0 010 2z"></path></svg>
                    </button>
                    
                    <div x-show="openActions" x-cloak x-transition:enter="transition ease-out duration-100" x-transition:enter-start="transform opacity-0 scale-95" x-transition:enter-end="transform opacity-100 scale-100" x-transition:leave="transition ease-in duration-75" x-transition:leave-start="transform opacity-100 scale-100" x-transition:leave-end="transform opacity-0 scale-95" class="absolute right-0 mt-2 w-56 rounded-2xl shadow-xl bg-gray-800 border border-gray-700 ring-1 ring-black ring-opacity-5 divide-y divide-gray-700/50 z-50">
                        <div class="py-1">
                            <a href="{{ route('personal.students.edit', $student) }}" class="group flex items-center px-4 py-2 text-sm text-gray-300 hover:bg-gray-700 hover:text-white">
                                <svg class="mr-3 h-5 w-5 text-gray-500 group-hover:text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                Editar Perfil
                            </a>
                            <button @click="showResetPassword = true; openActions = false" class="group flex w-full items-center px-4 py-2 text-sm text-gray-300 hover:bg-gray-700 hover:text-white">
                                <svg class="mr-3 h-5 w-5 text-gray-500 group-hover:text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"></path></svg>
                                Redefinir Senha
                            </button>
                        </div>
                        <div class="py-1">
                            <form action="{{ route('personal.students.toggle-status', $student) }}" method="POST">
                                @csrf
                                @method('PATCH')
                                <button type="submit" class="group flex w-full items-center px-4 py-2 text-sm {{ $student->is_active ? 'text-red-400 hover:bg-red-500/10' : 'text-green-400 hover:bg-green-500/10' }}">
                                    @if($student->is_active)
                                        <svg class="mr-3 h-5 w-5 text-red-500/70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18.364 18.364A9 9 0 005.636 5.636m12.728 12.728A9 9 0 015.636 5.636m12.728 12.728L5.636 5.636"></path></svg>
                                        Bloquear Acesso
                                    @else
                                        <svg class="mr-3 h-5 w-5 text-green-500/70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                                        Desbloquear Acesso
                                    @endif
                                </button>
                            </form>
                            <button type="button" @click="showDelete = true; openActions = false" class="group flex w-full items-center px-4 py-2 text-sm text-red-400 hover:bg-red-500/10">
                                <svg class="mr-3 h-5 w-5 text-red-500/70" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"></path></svg>
                                Apagar aluno
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <!-- Navegação de Abas -->
        <div class="bg-gray-800/30 border-t border-gray-700/50 px-6 sm:px-8 rounded-b-2xl">
            <nav class="-mb-px flex gap-6 sm:gap-8 overflow-x-auto hide-scrollbar" aria-label="Tabs">
                <button @click="activeTab = 'overview'" 
                        :class="activeTab === 'overview' ? 'border-indigo-500 text-indigo-400' : 'border-transparent text-gray-400 hover:text-gray-300 hover:border-gray-600'"
                        class="whitespace-nowrap py-4 border-b-2 font-medium text-sm transition-all duration-200">
                    Visão Geral
                </button>
                <button @click="activeTab = 'workouts'" 
                        :class="activeTab === 'workouts' ? 'border-indigo-500 text-indigo-400' : 'border-transparent text-gray-400 hover:text-gray-300 hover:border-gray-600'"
                        class="whitespace-nowrap py-4 border-b-2 font-medium text-sm transition-all duration-200">
                    Treinos
                </button>
                <button @click="activeTab = 'loads'"
                        :class="activeTab === 'loads' ? 'border-indigo-500 text-indigo-400' : 'border-transparent text-gray-400 hover:text-gray-300 hover:border-gray-600'"
                        class="whitespace-nowrap py-4 border-b-2 font-medium text-sm transition-all duration-200">
                    Cargas
                </button>
                <button @click="activeTab = 'diets'" 
                        :class="activeTab === 'diets' ? 'border-indigo-500 text-indigo-400' : 'border-transparent text-gray-400 hover:text-gray-300 hover:border-gray-600'"
                        class="whitespace-nowrap py-4 border-b-2 font-medium text-sm transition-all duration-200">
                    Dietas
                </button>
                <button @click="activeTab = 'measurements'" 
                        :class="activeTab === 'measurements' ? 'border-indigo-500 text-indigo-400' : 'border-transparent text-gray-400 hover:text-gray-300 hover:border-gray-600'"
                        class="whitespace-nowrap py-4 border-b-2 font-medium text-sm transition-all duration-200">
                    Histórico Avaliações
                </button>
                <button @click="activeTab = 'comparison'" 
                        :class="activeTab === 'comparison' ? 'border-indigo-500 text-indigo-400' : 'border-transparent text-gray-400 hover:text-gray-300 hover:border-gray-600'"
                        class="whitespace-nowrap py-4 border-b-2 font-medium text-sm transition-all duration-200">
                    Comparativo
                </button>
                <button @click="activeTab = 'evolution'"
                        :class="activeTab === 'evolution' ? 'border-indigo-500 text-indigo-400' : 'border-transparent text-gray-400 hover:text-gray-300 hover:border-gray-600'"
                        class="whitespace-nowrap py-4 border-b-2 font-medium text-sm transition-all duration-200">
                    Evolução
                </button>
                <button @click="activeTab = 'photos'"
                        :class="activeTab === 'photos' ? 'border-indigo-500 text-indigo-400' : 'border-transparent text-gray-400 hover:text-gray-300 hover:border-gray-600'"
                        class="whitespace-nowrap py-4 border-b-2 font-medium text-sm transition-all duration-200 flex items-center gap-1.5">
                    Fotos
                    @if($photosNew > 0)<span x-show="activeTab !== 'photos'" style="min-width:18px;height:18px;padding:0 5px;border-radius:99px;background:#8b5cf6;color:#fff;font-size:11px;font-weight:800;display:inline-grid;place-items:center;">{{ $photosNew }}</span>@endif
                </button>
                <button @click="activeTab = 'plan'"
                        :class="activeTab === 'plan' ? 'border-indigo-500 text-indigo-400' : 'border-transparent text-gray-400 hover:text-gray-300 hover:border-gray-600'"
                        class="whitespace-nowrap py-4 border-b-2 font-medium text-sm transition-all duration-200 flex items-center gap-1.5">
                    Plano
                    @if($currentPlan && $currentPlan->status !== 'active')<span style="width:7px;height:7px;border-radius:50%;background:{{ $currentPlan->status === 'suspended' ? '#f43f5e' : '#f59e0b' }}"></span>@endif
                </button>
                <button @click="activeTab = 'sales'"
                        :class="activeTab === 'sales' ? 'border-indigo-500 text-indigo-400' : 'border-transparent text-gray-400 hover:text-gray-300 hover:border-gray-600'"
                        class="whitespace-nowrap py-4 border-b-2 font-medium text-sm transition-all duration-200">
                    Vendas
                </button>
                <button @click="activeTab = 'finance'"
                        :class="activeTab === 'finance' ? 'border-indigo-500 text-indigo-400' : 'border-transparent text-gray-400 hover:text-gray-300 hover:border-gray-600'"
                        class="whitespace-nowrap py-4 border-b-2 font-medium text-sm transition-all duration-200">
                    Financeiro
                </button>
                <button @click="activeTab = 'documents'"
                        :class="activeTab === 'documents' ? 'border-indigo-500 text-indigo-400' : 'border-transparent text-gray-400 hover:text-gray-300 hover:border-gray-600'"
                        class="whitespace-nowrap py-4 border-b-2 font-medium text-sm transition-all duration-200">
                    Exames e laudos
                </button>
                @if($aiAssessments->isNotEmpty())
                <button @click="activeTab = 'ai_assessments'"
                        :class="activeTab === 'ai_assessments' ? 'border-purple-500 text-purple-400' : 'border-transparent text-gray-400 hover:text-gray-300 hover:border-gray-600'"
                        class="whitespace-nowrap py-4 border-b-2 font-medium text-sm transition-all duration-200 flex items-center gap-1.5">
                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                    Avaliações IA
                    <span class="bg-purple-600/30 text-purple-300 text-xs rounded-full px-1.5 py-0.5">{{ $aiAssessments->count() }}</span>
                </button>
                @endif

            </nav>
        </div>
    </div>

    <div x-show="showResetPassword"
         x-cloak
         x-transition.opacity
         @keydown.escape.window="showResetPassword = false"
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="background:rgba(20,20,40,.45)"
         @click.self="showResetPassword = false">
        <form action="{{ route('personal.students.reset-password', $student) }}" method="POST" class="w-full max-w-md bg-gray-800 border border-gray-700 rounded-xl p-5 space-y-4 shadow-2xl">
            @csrf
            @method('PATCH')
            <div class="flex items-center justify-between">
                <h3 class="text-base font-semibold text-white">Redefinir senha do aluno</h3>
                <button type="button" @click="showResetPassword = false" class="text-gray-400 hover:text-white">✕</button>
            </div>
            <div>
                <label class="block text-xs text-gray-400 mb-1">Nova senha</label>
                <input type="password" name="password" required minlength="6" class="w-full rounded-lg border border-gray-600 bg-gray-900 text-white px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="Digite a nova senha">
            </div>
            <div>
                <label class="block text-xs text-gray-400 mb-1">Confirmar nova senha</label>
                <input type="password" name="password_confirmation" required minlength="6" class="w-full rounded-lg border border-gray-600 bg-gray-900 text-white px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-indigo-500" placeholder="Repita a nova senha">
            </div>
            <div class="flex justify-end gap-2 pt-1">
                <button type="button" @click="showResetPassword = false" class="px-3 py-2 text-xs rounded-md border border-gray-600 text-gray-300 hover:bg-gray-700">Cancelar</button>
                <button type="submit" class="px-3 py-2 text-xs rounded-md bg-indigo-600 text-white hover:bg-indigo-700">Salvar senha</button>
            </div>
        </form>
    </div>


    <div x-show="showDelete" x-cloak x-transition.opacity @keydown.escape.window="showDelete = false"
         class="fixed inset-0 z-50 flex items-center justify-center p-4" style="background:rgba(20,20,40,.45)" @click.self="showDelete = false">
        <form action="{{ route('personal.students.destroy', $student) }}" method="POST" style="width:100%;max-width:440px;background:#fff;border-radius:18px;padding:22px;box-shadow:0 30px 60px rgba(0,0,0,.3);color:#0b0b12;">
            @csrf
            @method('DELETE')
            <div style="display:flex;align-items:center;gap:12px;">
                <div style="width:40px;height:40px;border-radius:12px;background:#fef2f2;color:#dc2626;display:grid;place-items:center;flex-shrink:0;">
                    <svg width="20" height="20" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                </div>
                <h3 style="font-size:17px;font-weight:800;">Apagar {{ $student->name }}?</h3>
            </div>
            <p style="margin-top:12px;font-size:14px;line-height:1.55;color:#4b4b60;">
                Saem junto: treinos, dietas, avaliações, fotos, histórico de treinos e os pagamentos dele no financeiro.
                <strong style="color:#b91c1c;">Não dá para desfazer.</strong>
            </p>
            <p style="margin-top:8px;font-size:13px;color:#6b6b80;">Se for um aluno que só parou de treinar, use "Bloquear acesso": guarda o histórico.</p>
            <label style="display:block;margin-top:14px;font-size:13px;font-weight:700;">Para confirmar, digite <span style="color:#b91c1c;">APAGAR</span></label>
            <input name="confirm" x-model="deleteText" autocomplete="off" placeholder="APAGAR"
                   style="margin-top:6px;width:100%;border:1.5px solid #e4e4ee;border-radius:10px;padding:10px 12px;font-size:14px;color:#0b0b12;background:#fff;">
            @error('confirm')<p style="margin-top:6px;font-size:12.5px;color:#b91c1c;">{{ $message }}</p>@enderror
            <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:16px;">
                <button type="button" @click="showDelete = false" style="padding:10px 14px;border-radius:10px;border:1px solid #e4e4ee;background:#fff;font-size:13px;font-weight:700;color:#33334a;">Cancelar</button>
                <button type="submit" :disabled="deleteText.trim().toUpperCase() !== 'APAGAR'" :style="deleteText.trim().toUpperCase() !== 'APAGAR' ? 'opacity:.45;cursor:not-allowed' : ''"
                        style="padding:10px 14px;border-radius:10px;border:0;background:#dc2626;color:#fff;font-size:13px;font-weight:800;">Apagar aluno</button>
            </div>
        </form>
    </div>

    <!-- Conteúdo das Abas -->
    <div class="mt-6 relative z-0">

        <!-- Aba: Evolução -->
        <div x-show="activeTab === 'evolution'" x-cloak>
            @include('personal.students._evolution_tab')
        </div>

        <!-- Aba: Plano -->
        <div x-show="activeTab === 'plan'" x-cloak>
            @include('personal.students._plan_tab')
        </div>

        <!-- Aba: Vendas -->
        <div x-show="activeTab === 'sales'" x-cloak>
            @include('personal.students._sales_tab')
        </div>

        <!-- Aba: Financeiro -->
        <div x-show="activeTab === 'finance'" x-cloak>
            @include('personal.students._finance_tab')
        </div>
        
        <!-- Aba: Fotos (consultoria online) -->
        <div x-show="activeTab === 'photos'" x-cloak>
            @include('personal.students._photos_tab')
        </div>

        <!-- Aba: Exames e laudos -->
        <div x-show="activeTab === 'documents'" x-cloak>
            @include('personal.students._documents_tab')
        </div>

        <!-- Aba: Visão Geral -->
        <div x-show="activeTab === 'overview'" x-transition:enter="transition ease-out duration-200">
            @include('personal.students._overview_summary')
            <div class="grid grid-cols-1 lg:grid-cols-3 gap-8">
                <!-- Card de Peso Recente -->
                <div class="lg:col-span-2 bg-gray-800/50 backdrop-blur-md border border-gray-700 rounded-2xl shadow-xl overflow-hidden flex flex-col h-full">
                    <div class="px-6 py-5 border-b border-gray-700/50 bg-gray-800/30 flex justify-between items-center">
                        <h3 class="text-lg font-bold text-white tracking-tight flex items-center gap-2">
                            <svg class="h-5 w-5 text-indigo-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z"></path></svg>
                            Últimas Pesagens
                        </h3>
                        <button @click="activeTab = 'measurements'" class="text-sm font-medium text-indigo-400 hover:text-indigo-300 transition-colors flex items-center gap-1">
                            Ver histórico <span aria-hidden="true">&rarr;</span>
                        </button>
                    </div>
                    <ul class="divide-y divide-gray-700/50 flex-1">
                        @forelse($measurements->take(5) as $measurement)
                            <li class="px-6 py-5 flex justify-between items-center hover:bg-gray-700/20 transition-colors group">
                                <div class="flex items-center gap-4">
                                    <div class="h-10 w-10 rounded-full bg-gray-700/50 flex items-center justify-center text-gray-400 group-hover:bg-indigo-500/10 group-hover:text-indigo-400 transition-colors">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                    </div>
                                    <div>
                                        <p class="text-sm font-medium text-white">{{ $measurement->date->format('d/m/Y') }}</p>
                                        <p class="text-xs text-gray-400">{{ $measurement->date->diffForHumans() }}</p>
                                    </div>
                                </div>
                                
                                <div class="flex items-center gap-6">
                                    <div class="text-right">
                                        <p class="text-sm font-bold text-white">{{ $measurement->weight }} kg</p>
                                        @if($measurement->body_fat)
                                            <p class="text-xs text-gray-400">{{ $measurement->body_fat }}% gordura</p>
                                        @endif
                                    </div>
                                    
                                    <button @click="$dispatch('open-measurement-modal', { 
                                        date: '{{ $measurement->date->format('d/m/Y') }}',
                                        weight: '{{ $measurement->weight }}',
                                        height: '{{ $measurement->height }}',
                                        body_fat: '{{ $measurement->body_fat }}',
                                        muscle_mass: '{{ $measurement->muscle_mass }}',
                                        ombro: '{{ $measurement->ombro }}',
                                        torax: '{{ $measurement->torax }}',
                                        waist: '{{ $measurement->waist }}',
                                        abdomen: '{{ $measurement->abdomen }}',
                                        abdomen_inferior: '{{ $measurement->abdomen_inferior }}',
                                        hips: '{{ $measurement->hips }}',
                                        right_thigh_proximal: '{{ $measurement->right_thigh_proximal }}',
                                        right_thigh_medial: '{{ $measurement->right_thigh_medial }}',
                                        right_thigh_distal: '{{ $measurement->right_thigh_distal }}',
                                        left_thigh_proximal: '{{ $measurement->left_thigh_proximal }}',
                                        left_thigh_medial: '{{ $measurement->left_thigh_medial }}',
                                        left_thigh_distal: '{{ $measurement->left_thigh_distal }}',
                                        left_calf: '{{ $measurement->left_calf }}',
                                        right_calf: '{{ $measurement->right_calf }}',
                                        left_arm: '{{ $measurement->left_arm }}',
                                        right_arm: '{{ $measurement->right_arm }}',
                                        left_arm_contracted: '{{ $measurement->left_arm_contracted }}',
                                        right_arm_contracted: '{{ $measurement->right_arm_contracted }}',
                                        left_forearm: '{{ $measurement->left_forearm }}',
                                        right_forearm: '{{ $measurement->right_forearm }}',
                                        injuries: {{ \Illuminate\Support\Js::from((string) ($measurement->injuries ?? 'Nenhuma')) }},
                                        medications: {{ \Illuminate\Support\Js::from((string) ($measurement->medications ?? 'Nenhum')) }},
                                        surgeries: {{ \Illuminate\Support\Js::from((string) ($measurement->surgeries ?? 'Nenhuma')) }},
                                        pain_points: {{ \Illuminate\Support\Js::from((string) ($measurement->pain_points ?? 'Nenhuma')) }},
                                        habits: {{ \Illuminate\Support\Js::from((string) ($measurement->habits ?? 'Não informado')) }},
                                        goal: {{ \Illuminate\Support\Js::from((string) ($measurement->goal ?? 'Não informado')) }},
                                        notes: {{ \Illuminate\Support\Js::from((string) ($measurement->notes ?? 'Sem observações')) }},
                                        photo_front: '{{ $measurement->photo_front ? '/' . ltrim(route('measurement.photo', [$measurement->id, 'front'], false), '/') . '?v=' . ($measurement->updated_at?->timestamp ?? time()) : '' }}',
                                        photo_side: '{{ $measurement->photo_side ? '/' . ltrim(route('measurement.photo', [$measurement->id, 'side'], false), '/') . '?v=' . ($measurement->updated_at?->timestamp ?? time()) : '' }}',
                                        photo_back: '{{ $measurement->photo_back ? '/' . ltrim(route('measurement.photo', [$measurement->id, 'back'], false), '/') . '?v=' . ($measurement->updated_at?->timestamp ?? time()) : '' }}',
                                        guedes_density: '{{ $measurement->guedes_density }}',
                                        guedes_fat_pct: '{{ $measurement->guedes_fat_pct }}',
                                        guedes_fat_mass: '{{ $measurement->guedes_fat_mass }}',
                                        guedes_lean_mass: '{{ $measurement->guedes_lean_mass }}',
                                        pollock3_density: '{{ $measurement->pollock3_density }}',
                                        pollock3_fat_pct: '{{ $measurement->pollock3_fat_pct }}',
                                        pollock3_fat_mass: '{{ $measurement->pollock3_fat_mass }}',
                                        pollock3_lean_mass: '{{ $measurement->pollock3_lean_mass }}',
                                        pollock7_density: '{{ $measurement->pollock7_density }}',
                                        pollock7_fat_pct: '{{ $measurement->pollock7_fat_pct }}',
                                        pollock7_fat_mass: '{{ $measurement->pollock7_fat_mass }}',
                                        pollock7_lean_mass: '{{ $measurement->pollock7_lean_mass }}'
                                    })" class="p-2 rounded-lg text-gray-500 hover:text-indigo-400 hover:bg-indigo-500/10 transition-all" title="Ver Detalhes">
                                        <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                    </button>
                                </div>
                            </li>
                        @empty
                            <li class="px-6 py-12 text-center">
                                <div class="mx-auto h-12 w-12 text-gray-500 mb-3">
                                    <svg class="h-full w-full" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                                </div>
                                <p class="text-gray-400 text-sm">Nenhuma avaliação registrada ainda.</p>
                            </li>
                        @endforelse
                    </ul>
                </div>

                <!-- Resumo Rápido -->
                <div class="bg-gray-800/50 backdrop-blur-md border border-gray-700 rounded-2xl shadow-xl p-6 lg:p-8 h-fit">
                    <h3 class="text-lg font-bold text-white mb-6 flex items-center gap-2">
                        <svg class="h-5 w-5 text-green-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"></path></svg>
                        Status Atual
                    </h3>
                    @if($measurements->isNotEmpty())
                        <div class="space-y-6">
                            <div class="bg-gray-700/30 rounded-xl p-4 border border-gray-600/30">
                                <dt class="text-sm font-medium text-gray-400 mb-1">Peso Atual</dt>
                                <dd class="text-3xl font-bold text-white tracking-tight">{{ $measurements->first()->weight }} <span class="text-lg font-medium text-gray-500">kg</span></dd>
                            </div>
                            
                            <div class="bg-gray-700/30 rounded-xl p-4 border border-gray-600/30">
                                <dt class="text-sm font-medium text-gray-400 mb-1">Altura</dt>
                                <dd class="text-3xl font-bold text-white tracking-tight">{{ $measurements->first()->height ? rtrim(rtrim(number_format((float) $measurements->first()->height, 2, ',', ''), '0'), ',') : '-' }} <span class="text-lg font-medium text-gray-500">{{ (float) $measurements->first()->height > 3 ? 'cm' : 'm' }}</span></dd>
                            </div>

                            <div class="bg-gray-700/30 rounded-xl p-4 border border-gray-600/30">
                                <dt class="text-sm font-medium text-gray-400 mb-1">IMC (Estimado)</dt>
                                <dd class="flex items-baseline gap-2">
                                    <span class="text-3xl font-bold text-white tracking-tight">
                                    @php
                                        $h = $measurements->first()->height;
                                        $w = $measurements->first()->weight;
                                        $imc = 0;
                                        if ($h > 0) {
                                            // Se altura for maior que 3, assume que é CM e converte para Metros
                                            if ($h > 3) {
                                                $h = $h / 100;
                                            }
                                            $imc = $w / ($h * $h);
                                        }
                                    @endphp
                                    @if($imc > 0)
                                        {{ number_format($imc, 1) }}
                                    @else
                                        -
                                    @endif
                                    </span>
                                    
                                    @if($imc > 0)
                                        <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium
                                            @if($imc < 18.5) bg-yellow-500/10 text-yellow-400
                                            @elseif($imc < 25) bg-green-500/10 text-green-400
                                            @elseif($imc < 30) bg-orange-500/10 text-orange-400
                                            @else bg-red-500/10 text-red-400
                                            @endif">
                                            @if($imc < 18.5) Abaixo do peso
                                            @elseif($imc < 25) Normal
                                            @elseif($imc < 30) Sobrepeso
                                            @else Obesidade
                                            @endif
                                        </span>
                                    @endif
                                </dd>
                            </div>
                        </div>
                    @else
                        <p class="text-gray-400 text-center py-8">Sem dados suficientes.</p>
                    @endif
                </div>
            </div>
        </div>

        <!-- Aba: Treinos -->
        <div x-show="activeTab === 'workouts'" x-cloak>
            @include('personal.students._workouts_tab')
        </div>

        <!-- Aba: Cargas -->
        <div x-show="activeTab === 'loads'" x-cloak>
            @include('workouts.partials.loads-script')
            @include('personal.students._loads_tab')
        </div>

        <!-- Aba: Dietas -->
        <div x-show="activeTab === 'diets'" x-cloak x-data="{ del: null }">
            <style>
                .sd-head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin-bottom: 14px; }
                .sd-title { font-size: 17px; font-weight: 800; color: #0b0b12; }
                .sd-sub { margin-top: 2px; font-size: 13px; color: #6b6b80; }
                .sd-new { display: inline-flex; align-items: center; gap: 6px; padding: 9px 14px; border-radius: 10px; font-size: 13px; font-weight: 700; color: #fff; background: linear-gradient(135deg, #22d3ee, #a855f7); box-shadow: 0 6px 18px rgba(139, 92, 246, .25); }
                .sd-new svg { width: 15px; height: 15px; }
                .sd-row { display: flex; align-items: center; gap: 10px; padding: 0 12px 0 0; }
                .sd-row > a { flex: 1; min-width: 0; padding: 16px; }
                .sd-acts { display: flex; align-items: center; gap: 8px; flex-shrink: 0; }
                .sd-acts form { margin: 0; }
                .sd-tg { font-size: 12px; font-weight: 700; padding: 6px 10px; border-radius: 9px; border: 1px solid #d4d4dc; background: #fff; color: #3f3f50; cursor: pointer; white-space: nowrap; }
                .sd-tg:hover { border-color: #8b5cf6; color: #6d28d9; }
                .sd-del { width: 32px; height: 32px; border-radius: 9px; border: 1px solid #f3c2c2; background: #fff; color: #dc2626; display: grid; place-items: center; cursor: pointer; }
                .sd-del:hover { background: #fef2f2; }
                .sd-del svg { width: 16px; height: 16px; }
                .sd-modal { position: fixed; inset: 0; z-index: 80; background: rgba(9, 9, 13, .55); display: grid; place-items: center; padding: 20px; }
                .sd-box { width: 100%; max-width: 380px; background: #fff; border-radius: 18px; padding: 22px; box-shadow: 0 20px 50px rgba(0,0,0,.25); color: #0b0b12; }
                .sd-box h3 { margin: 0 0 6px; font-size: 17px; font-weight: 800; }
                .sd-box p { margin: 0 0 18px; font-size: 14px; color: #6b6b80; line-height: 1.5; }
                .sd-box .row { display: flex; gap: 10px; justify-content: flex-end; }
                .sd-box button { padding: 9px 16px; border-radius: 10px; font-weight: 700; font-size: 14px; cursor: pointer; border: 1px solid #e4e4ec; background: #fff; color: #3f3f50; }
                .sd-box button.danger { background: #dc2626; border-color: #dc2626; color: #fff; }
                @media (max-width: 560px) {
                    .sd-row { flex-wrap: wrap; padding: 0 0 12px; }
                    .sd-row > a { flex-basis: 100%; padding-bottom: 8px; }
                    .sd-acts { padding: 0 16px; width: 100%; }
                    .sd-acts .sd-pill { margin-right: auto; }
                }
            </style>
            @php
                $sdFirst = \Illuminate\Support\Str::of($student->name)->explode(' ')->first();
                $sdActive = $diets->where('is_active', true)->count();
                $sdNewUrl = route('diets.create', ['student_id' => $student->id, 'voltar' => '/personal/alunos/' . $student->id . '?aba=dietas']);
            @endphp
            <div class="sd-head">
                <div>
                    <p class="sd-title">Dietas de {{ $sdFirst }}</p>
                    <p class="sd-sub">{{ $diets->count() }} {{ $diets->count() === 1 ? 'dieta' : 'dietas' }} · <b style="color:#059669;">{{ $sdActive }} {{ $sdActive === 1 ? 'ativa' : 'ativas' }}</b></p>
                </div>
                <a href="{{ $sdNewUrl }}" class="sd-new">
                    <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-width="2.6" d="M12 5v14m7-7H5"/></svg>
                    Criar dieta
                </a>
            </div>
            <div class="bg-gray-800/50 backdrop-blur-md border border-gray-700 rounded-2xl shadow-xl overflow-hidden">
                <ul class="divide-y divide-gray-700/50">
                    @forelse($diets as $diet)
                        <li class="sd-row hover:bg-gray-700/30 transition-colors">
                            <a href="{{ route('diets.show', $diet) }}">
                                <p class="text-sm font-medium text-green-400">{{ $diet->name }}</p>
                                <p class="text-xs text-gray-400">{{ $diet->goal }}@if($diet->hasDays())<span style="color:#6d28d9;font-weight:600;">{{ $diet->goal ? ' · ' : '' }}{{ $diet->daysLabel() }}</span>@endif</p>
                            </a>
                            <div class="sd-acts">
                                <span class="sd-pill px-2 inline-flex text-xs leading-5 font-semibold rounded-full {{ $diet->is_active ? 'bg-green-600/20 text-green-400' : 'bg-gray-600/20 text-gray-400' }}">
                                    {{ $diet->is_active ? 'Ativo' : 'Inativo' }}
                                </span>
                                @if((int) $diet->nutritionist_id === (int) auth()->id())
                                    <form method="POST" action="{{ route('diets.toggle-active', $diet) }}">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit" class="sd-tg">{{ $diet->is_active ? 'Desativar' : 'Ativar' }}</button>
                                    </form>
                                    <button type="button" class="sd-del" title="Apagar dieta" aria-label="Apagar dieta {{ $diet->name }}"
                                            @click="del = { name: @js($diet->name), url: @js(route('diets.destroy', $diet)) }">
                                        <svg fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M4 7h16M10 11v6M14 11v6M5 7l1 12a2 2 0 002 2h8a2 2 0 002-2l1-12M9 7V4a1 1 0 011-1h4a1 1 0 011 1v3"/></svg>
                                    </button>
                                @endif
                            </div>
                        </li>
                    @empty
                        <li class="px-4 py-8 text-center text-gray-400">
                            <p style="font-weight:700;color:#33334a;">{{ $sdFirst }} ainda não tem dieta</p>
                            <a href="{{ $sdNewUrl }}" class="sd-new" style="margin-top:14px;">Montar a primeira dieta</a>
                        </li>
                    @endforelse
                </ul>
            </div>

            {{-- Confirmação de apagar (dentro da página) --}}
            <template x-teleport="body">
                <div class="sd-modal" x-show="del" x-cloak x-transition.opacity @keydown.escape.window="del = null" @click.self="del = null">
                    <div class="sd-box" role="dialog" aria-modal="true">
                        <h3>Apagar a dieta <span x-text="del ? '&quot;' + del.name + '&quot;' : ''"></span>?</h3>
                        <p>Isso não pode ser desfeito. As refeições e os alimentos dela também são apagados.</p>
                        <form method="POST" :action="del ? del.url : ''" class="row">
                            @csrf
                            @method('DELETE')
                            <button type="button" @click="del = null">Cancelar</button>
                            <button type="submit" class="danger">Apagar</button>
                        </form>
                    </div>
                </div>
            </template>
        </div>

        <!-- Aba: Histórico de Avaliações (CRUD Completo) -->
        <div x-show="activeTab === 'measurements'" x-cloak>
            <div class="bg-gray-800/50 backdrop-blur-md border border-gray-700 rounded-2xl shadow-xl overflow-hidden">
                <div class="px-6 py-5 border-b border-gray-700/50 sm:px-8 flex justify-between items-center bg-gray-800/30">
                    <h3 class="text-lg leading-6 font-bold text-white tracking-tight">Histórico Completo</h3>
                    <a href="{{ route('personal.measurements.create', $student) }}" class="inline-flex items-center px-3 py-1.5 border border-transparent text-xs font-medium rounded-lg shadow-lg text-white bg-gradient-to-r from-indigo-600 to-purple-600 hover:from-indigo-700 hover:to-purple-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-offset-gray-900 focus:ring-indigo-500 transition-all duration-300">
                        + Nova Medida
                    </a>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-700">
                        <thead class="bg-gray-800/50">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider">Data</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider">Peso</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider">Gordura</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider">Massa Muscular</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-300 uppercase tracking-wider">Fotos</th>
                                <th scope="col" class="relative px-6 py-3">
                                    <span class="sr-only">Ações</span>
                                </th>
                            </tr>
                        </thead>
                        <tbody class="bg-gray-800/30 divide-y divide-gray-700">
                            @forelse($measurements as $measurement)
                                <tr class="hover:bg-gray-700/30 transition-colors">
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-bold text-white">
                                        {{ $measurement->date->format('d/m/Y') }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-300">
                                        {{ $measurement->weight }} kg
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-300">
                                        {{ $measurement->body_fat ? $measurement->body_fat . '%' : '-' }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-300">
                                        {{ $measurement->muscle_mass ? $measurement->muscle_mass . ' kg' : '-' }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-300">
                                        @php
                                            $photoItems = [];

                                            if ($measurement->photo_front) {
                                                $photoItems[] = [
                                                    'label' => 'Frente',
                                                    'url' => route('measurement.photo', [$measurement->id, 'front']) . '?v=' . ($measurement->updated_at?->timestamp ?? time()),
                                                ];
                                            }

                                            if ($measurement->photo_back) {
                                                $photoItems[] = [
                                                    'label' => 'Costas',
                                                    'url' => route('measurement.photo', [$measurement->id, 'back']) . '?v=' . ($measurement->updated_at?->timestamp ?? time()),
                                                ];
                                            }

                                            if ($measurement->photo_side_right || $measurement->photo_side) {
                                                $photoItems[] = [
                                                    'label' => 'Lado D',
                                                    'url' => route('measurement.photo', [$measurement->id, 'side_right']) . '?v=' . ($measurement->updated_at?->timestamp ?? time()),
                                                ];
                                            }

                                            if ($measurement->photo_side_left) {
                                                $photoItems[] = [
                                                    'label' => 'Lado E',
                                                    'url' => route('measurement.photo', [$measurement->id, 'side_left']) . '?v=' . ($measurement->updated_at?->timestamp ?? time()),
                                                ];
                                            }

                                            if (is_array($measurement->extra_photos)) {
                                                foreach ($measurement->extra_photos as $index => $extraPhotoPath) {
                                                    $photoItems[] = [
                                                        'label' => 'Extra ' . ($index + 1),
                                                        'url' => route('measurement.photo.extra', [$measurement->id, $index]) . '?v=' . ($measurement->updated_at?->timestamp ?? time()),
                                                    ];
                                                }
                                            }

                                            $photoModalPayload = [
                                                'date' => $measurement->date->format('d/m/Y'),
                                                'photos' => $photoItems,
                                            ];
                                        @endphp

                                        @if(count($photoItems) > 0)
                                            @php $photoCount = count($photoItems); @endphp
                                            <script type="application/json" id="photos-payload-{{ $measurement->id }}">@json($photoModalPayload)</script>
                                            <button
                                                type="button"
                                                onclick="openMeasurementPhotosModal({{ $measurement->id }})"
                                                class="inline-flex items-center justify-center h-8 w-8 rounded-lg border border-zinc-600 text-indigo-300 bg-zinc-800/60 hover:bg-zinc-700/80 hover:border-indigo-500 transition-colors"
                                                title="Ver {{ $photoCount }} imagem(ns)"
                                            >
                                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path></svg>
                                                <span class="sr-only">Ver imagens</span>
                                            </button>
                                        @else
                                            <span class="text-gray-500">-</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <!-- Botão Ver Detalhes (Modal) -->
                                        <button @click="$dispatch('open-measurement-modal', { 
                                            date: '{{ $measurement->date->format('d/m/Y') }}',
                                            weight: '{{ $measurement->weight }}',
                                            height: '{{ $measurement->height }}',
                                            body_fat: '{{ $measurement->body_fat }}',
                                            muscle_mass: '{{ $measurement->muscle_mass }}',
                                            ombro: '{{ $measurement->ombro }}',
                                            torax: '{{ $measurement->torax }}',
                                            waist: '{{ $measurement->waist }}',
                                            abdomen: '{{ $measurement->abdomen }}',
                                            abdomen_inferior: '{{ $measurement->abdomen_inferior }}',
                                            hips: '{{ $measurement->hips }}',
                                            right_thigh_proximal: '{{ $measurement->right_thigh_proximal }}',
                                            right_thigh_medial: '{{ $measurement->right_thigh_medial }}',
                                            right_thigh_distal: '{{ $measurement->right_thigh_distal }}',
                                            left_thigh_proximal: '{{ $measurement->left_thigh_proximal }}',
                                            left_thigh_medial: '{{ $measurement->left_thigh_medial }}',
                                            left_thigh_distal: '{{ $measurement->left_thigh_distal }}',
                                            left_calf: '{{ $measurement->left_calf }}',
                                            right_calf: '{{ $measurement->right_calf }}',
                                            left_arm: '{{ $measurement->left_arm }}',
                                            right_arm: '{{ $measurement->right_arm }}',
                                            left_arm_contracted: '{{ $measurement->left_arm_contracted }}',
                                            right_arm_contracted: '{{ $measurement->right_arm_contracted }}',
                                            left_forearm: '{{ $measurement->left_forearm }}',
                                            right_forearm: '{{ $measurement->right_forearm }}',
                                            injuries: {{ \Illuminate\Support\Js::from((string) ($measurement->injuries ?? 'Nenhuma')) }},
                                            medications: {{ \Illuminate\Support\Js::from((string) ($measurement->medications ?? 'Nenhum')) }},
                                            surgeries: {{ \Illuminate\Support\Js::from((string) ($measurement->surgeries ?? 'Nenhuma')) }},
                                            pain_points: {{ \Illuminate\Support\Js::from((string) ($measurement->pain_points ?? 'Nenhuma')) }},
                                            habits: {{ \Illuminate\Support\Js::from((string) ($measurement->habits ?? 'Não informado')) }},
                                            goal: {{ \Illuminate\Support\Js::from((string) ($measurement->goal ?? 'Não informado')) }},
                                            notes: {{ \Illuminate\Support\Js::from((string) ($measurement->notes ?? 'Sem observações')) }},
                                            photo_front: '{{ $measurement->photo_front ? '/' . ltrim(route('measurement.photo', [$measurement->id, 'front'], false), '/') . '?v=' . ($measurement->updated_at?->timestamp ?? time()) : '' }}',
                                            photo_side: '{{ $measurement->photo_side ? '/' . ltrim(route('measurement.photo', [$measurement->id, 'side'], false), '/') . '?v=' . ($measurement->updated_at?->timestamp ?? time()) : '' }}',
                                            photo_back: '{{ $measurement->photo_back ? '/' . ltrim(route('measurement.photo', [$measurement->id, 'back'], false), '/') . '?v=' . ($measurement->updated_at?->timestamp ?? time()) : '' }}',
                                            guedes_density: '{{ $measurement->guedes_density }}',
                                            guedes_fat_pct: '{{ $measurement->guedes_fat_pct }}',
                                            guedes_fat_mass: '{{ $measurement->guedes_fat_mass }}',
                                            guedes_lean_mass: '{{ $measurement->guedes_lean_mass }}',
                                            pollock3_density: '{{ $measurement->pollock3_density }}',
                                            pollock3_fat_pct: '{{ $measurement->pollock3_fat_pct }}',
                                            pollock3_fat_mass: '{{ $measurement->pollock3_fat_mass }}',
                                            pollock3_lean_mass: '{{ $measurement->pollock3_lean_mass }}',
                                            pollock7_density: '{{ $measurement->pollock7_density }}',
                                            pollock7_fat_pct: '{{ $measurement->pollock7_fat_pct }}',
                                            pollock7_fat_mass: '{{ $measurement->pollock7_fat_mass }}',
                                            pollock7_lean_mass: '{{ $measurement->pollock7_lean_mass }}'
                                        })" class="text-gray-300 hover:text-white mr-4 transition-colors" title="Ver Detalhes">
                                            <svg class="h-5 w-5 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path></svg>
                                        </button>

                                        <a href="{{ route('personal.measurements.result-pdf', $measurement) }}" class="text-emerald-500 hover:text-emerald-400 mr-4 transition-colors" title="Resultado da avaliação (PDF para o aluno)">
                                            <svg class="h-5 w-5 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3M6 20h12a2 2 0 002-2V8l-6-6H6a2 2 0 00-2 2v14a2 2 0 002 2z"></path></svg>
                                        </a>

                                        <a href="{{ route('personal.measurements.edit', $measurement) }}" class="text-indigo-400 hover:text-indigo-300 mr-4 transition-colors" title="Editar">
                                            <svg class="h-5 w-5 inline" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"></path></svg>
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-10 text-center text-gray-400">
                                        Nenhuma avaliação registrada.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <!-- Aba: Comparativo de fotos -->
        <div x-show="activeTab === 'comparison'" x-cloak>
            @include('personal.students._comparison_tab')
        </div>

    </div>

    <!-- ══ Avaliações com IA ══════════════════════════════════════════════════ -->
    @if($aiAssessments->isNotEmpty())
    <div x-show="activeTab === 'ai_assessments'" x-cloak class="space-y-4">
        <div class="flex items-center justify-between mb-2">
            <h3 class="text-base font-semibold text-white flex items-center gap-2">
                <svg class="w-4 h-4 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                Histórico de Avaliações com IA
            </h3>
            <span class="text-xs text-gray-500">{{ $aiAssessments->count() }} {{ $aiAssessments->count() === 1 ? 'avaliação' : 'avaliações' }}</span>
        </div>

        @foreach($aiAssessments as $ai)
        @php
            $data    = $ai->ai_analysis_data ?? [];
            $posture = $data['posture_analysis'] ?? [];
            $body    = $data['body_composition'] ?? [];
            $obs     = $data['observations'] ?? [];
            $rec     = $data['recommendations'] ?? [];
        @endphp
        <div x-data="{ expanded: false }" class="bg-zinc-900 border border-zinc-700/60 rounded-2xl overflow-hidden">
            <button type="button" @click="expanded = !expanded"
                class="w-full flex items-center justify-between px-5 py-4 hover:bg-zinc-800/50 transition-colors text-left">
                <div class="flex items-center gap-4">
                    <div class="w-9 h-9 rounded-xl bg-purple-600/20 flex items-center justify-center shrink-0">
                        <svg class="w-4 h-4 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.663 17h4.673M12 3v1m6.364 1.636l-.707.707M21 12h-1M4 12H3m3.343-5.657l-.707-.707m2.828 9.9a5 5 0 117.072 0l-.548.547A3.374 3.374 0 0014 18.469V19a2 2 0 11-4 0v-.531c0-.895-.356-1.754-.988-2.386l-.548-.547z"/></svg>
                    </div>
                    @php
                        $postureLabels = [
                            'lordosis' => 'Lordose',
                            'scoliosis' => 'Escoliose',
                            'shoulders' => 'Ombros',
                            'head_position' => 'Cabeça',
                            'knees' => 'Joelhos',
                            'feet' => 'Pés',
                        ];
                    @endphp
                    <div>
                        <p class="text-sm font-semibold text-white">{{ $ai->created_at->format('d/m/Y \à\s H:i') }}</p>
                        <p class="text-xs text-gray-400 mt-0.5">
                            @if($ai->goal)<span class="text-purple-400">{{ $ai->goal }}</span>@endif
                            @if($ai->experience_level) · {{ $ai->experience_level }}@endif
                        </p>
                    </div>
                </div>
                <div class="flex items-center gap-3">
                    @if($ai->workoutPlan)
                    <span class="hidden sm:inline-flex items-center gap-1 text-xs text-emerald-400 bg-emerald-400/10 rounded-full px-2.5 py-1">
                        <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"/></svg>
                        {{ $ai->workoutPlan->name }}
                    </span>
                    @endif
                    <a href="{{ route('personal.ai-assessment.saved-pdf', $ai) }}"
                       target="_blank"
                       @click.stop
                       class="inline-flex items-center gap-1 text-xs text-gray-400 hover:text-white bg-zinc-800 hover:bg-zinc-700 border border-zinc-700 rounded-lg px-2.5 py-1.5 transition-colors">
                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
                        PDF
                    </a>
                    <svg class="w-4 h-4 text-gray-500 transition-transform" :class="expanded ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                </div>
            </button>

            <div x-show="expanded" x-cloak
                x-transition:enter="transition ease-out duration-200" x-transition:enter-start="opacity-0 -translate-y-1" x-transition:enter-end="opacity-100 translate-y-0">
                <div class="border-t border-zinc-700/50 px-5 py-5 space-y-5">

                    {{-- Análise Postural --}}
                    @if(!empty($posture))
                    <div>
                        <h4 class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-3 flex items-center gap-1.5">
                            <svg class="w-3.5 h-3.5 text-purple-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                            Análise Postural
                        </h4>
                        <div class="grid grid-cols-2 sm:grid-cols-3 gap-2">
                            @foreach($posture as $key => $value)
                            @if($value && strtolower(is_array($value) ? implode(', ', $value) : (string)$value) !== 'normal')
                            <div class="bg-zinc-800/60 rounded-xl px-3 py-2">
                                <p class="text-xs text-gray-500">{{ $postureLabels[$key] ?? str_replace('_', ' ', $key) }}</p>
                                <p class="text-xs text-orange-300 font-medium mt-0.5">{{ is_array($value) ? implode(', ', $value) : $value }}</p>
                            </div>
                            @endif
                            @endforeach
                        </div>
                    </div>
                    @endif

                    {{-- Composição Corporal --}}
                    @if(!empty($body))
                    <div>
                        <h4 class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-3">Composição Corporal</h4>
                        <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                            @foreach($body as $key => $value)
                            @if($value)
                            <div class="bg-zinc-800/60 rounded-xl px-3 py-2">
                                <p class="text-xs text-gray-500 capitalize">{{ str_replace('_', ' ', $key) }}</p>
                                <p class="text-xs text-white font-medium mt-0.5">{{ is_array($value) ? implode(', ', $value) : $value }}</p>
                            </div>
                            @endif
                            @endforeach
                        </div>
                    </div>
                    @endif

                    {{-- Observações --}}
                    @if(!empty($obs))
                    <div>
                        <h4 class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Observações</h4>
                        <ul class="space-y-1.5">
                            @foreach((is_array($obs) ? $obs : [$obs]) as $o)
                            <li class="flex items-start gap-2 text-xs text-gray-300">
                                <span class="text-purple-400 mt-0.5 shrink-0">•</span>{{ $o }}
                            </li>
                            @endforeach
                        </ul>
                    </div>
                    @endif

                    {{-- Recomendações --}}
                    @if(!empty($rec))
                    <div>
                        <h4 class="text-xs font-semibold text-gray-400 uppercase tracking-wider mb-2">Recomendações</h4>
                        <ul class="space-y-1.5">
                            @foreach((is_array($rec) ? $rec : [$rec]) as $r)
                            <li class="flex items-start gap-2 text-xs text-gray-300">
                                <span class="text-emerald-400 mt-0.5 shrink-0">✓</span>{{ $r }}
                            </li>
                            @endforeach
                        </ul>
                    </div>
                    @endif

                    {{-- Treino vinculado --}}
                    @if($ai->workoutPlan)
                    <div class="flex items-center justify-between bg-emerald-500/10 border border-emerald-500/20 rounded-xl px-4 py-3">
                        <div>
                            <p class="text-xs text-emerald-400 font-semibold">Treino vinculado</p>
                            <p class="text-xs text-gray-300 mt-0.5">{{ $ai->workoutPlan->name }}</p>
                        </div>
                        <a href="{{ route('workouts.show', $ai->workoutPlan) }}"
                           class="text-xs text-emerald-400 hover:text-emerald-300 underline transition-colors">
                            Ver treino →
                        </a>
                    </div>
                    @endif

                </div>
            </div>
        </div>
        @endforeach
    </div>
    @endif



    <!-- Image Modal (Reutilizado do Alpine acima, mas precisa estar fora do x-data de tabs para funcionar em tudo ou duplicado) -->
    <!-- Vamos usar um modal global ou específico para a aba de comparação -->
    <div x-show="modalOpen" class="stu-dark fixed inset-0 z-50 flex items-center justify-center bg-black bg-opacity-95 p-4" x-cloak @click="modalOpen = false" x-data="{ modalOpen: false, modalImage: '' }" @open-comparison-modal.window="modalOpen = true; modalImage = $event.detail">
        <div class="relative max-w-4xl w-full h-full flex items-center justify-center">
             <button @click="modalOpen = false" class="absolute top-0 right-0 m-4 text-white text-4xl font-light">&times;</button>
             <img :src="modalImage" class="max-w-full max-h-full rounded shadow-2xl">
        </div>
    </div>


    <!-- Modal de Detalhes da Avaliação -->
    <div x-data="{ 
            open: false, 
            data: {},
            fmtCirc(value) {
                if (value === null || value === undefined || value === '') return '-';
                const parsed = Number(String(value).replace(',', '.'));
                return Number.isFinite(parsed) ? parsed.toFixed(2) : '-';
            }
        }" 
         @open-measurement-modal.window="open = true; data = $event.detail"
         x-show="open" 
         id="mdModal"
         class="fixed inset-0 overflow-y-auto" 
         style="z-index: 5000; display: none;"
         aria-labelledby="modal-title" role="dialog" aria-modal="true">
        <div class="flex items-end justify-center min-h-screen pt-4 px-4 pb-20 text-center sm:block sm:p-0">
            <!-- Backdrop -->
            <div x-show="open" 
                 x-transition:enter="ease-out duration-300" 
                 x-transition:enter-start="opacity-0" 
                 x-transition:enter-end="opacity-100" 
                 x-transition:leave="ease-in duration-200" 
                 x-transition:leave-start="opacity-100" 
                 x-transition:leave-end="opacity-0" 
                 class="fixed inset-0 bg-black/80 transition-opacity" 
                 style="z-index: 1;"
                 aria-hidden="true" 
                 @click="open = false"></div>

            <span class="hidden sm:inline-block sm:align-middle sm:h-screen" aria-hidden="true">&#8203;</span>

            <!-- Modal Content -->
            <div x-show="open" 
                 x-transition:enter="ease-out duration-300" 
                 x-transition:enter-start="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" 
                 x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100" 
                 x-transition:leave="ease-in duration-200" 
                 x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100" 
                 x-transition:leave-end="opacity-0 translate-y-4 sm:translate-y-0 sm:scale-95" 
                 class="inline-block align-bottom bg-zinc-900 border border-zinc-700 rounded-xl px-4 pt-5 pb-4 text-left overflow-hidden shadow-xl transform transition-all sm:my-8 sm:align-middle sm:max-w-3xl sm:w-full sm:p-8 relative md-panel"
                 style="z-index: 10;">
                <div>
                    <div class="mx-auto flex items-center justify-center h-12 w-12 rounded-full bg-teal-900/30 border border-teal-800/40">
                        <svg class="h-6 w-6 text-teal-300" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01"></path></svg>
                    </div>
                    <div class="mt-3 text-center sm:mt-5">
                        <h3 class="text-lg leading-6 font-bold text-stone-100" id="modal-title">
                            Detalhes da Avaliação (<span x-text="data.date"></span>)
                        </h3>
                        
                        <div class="mt-4 text-left space-y-6">
                            <!-- Medidas Básicas & Corporais -->
                            <div>
                                <h4 class="text-sm font-bold text-teal-300 mb-2 border-b border-zinc-700 pb-1">Composição Corporal</h4>
                                <div class="grid grid-cols-2 md:grid-cols-4 gap-4 bg-zinc-800/60 p-3 rounded-lg border border-zinc-700">
                                    <div><p class="text-xs text-stone-400">Peso</p><p class="font-semibold text-stone-100" x-text="data.weight + ' kg'"></p></div>
                                    <div><p class="text-xs text-stone-400">Altura</p><p class="font-semibold text-stone-100" x-text="data.height ? (parseFloat(data.height) > 3 ? parseFloat(data.height) + ' cm' : data.height + ' m') : '-'"></p></div>
                                    <div><p class="text-xs text-stone-400">% Gordura</p><p class="font-semibold text-stone-100" x-text="data.body_fat ? data.body_fat + '%' : '-'"></p></div>
                                    <div><p class="text-xs text-stone-400">Massa Musc.</p><p class="font-semibold text-stone-100" x-text="data.muscle_mass ? data.muscle_mass + ' kg' : '-'"></p></div>
                                </div>
                            </div>

                            <!-- Circunferências -->
                            <div>
                                <h4 class="text-sm font-bold text-teal-300 mb-2 border-b border-zinc-700 pb-1">Circunferências (cm)</h4>
                                <div class="grid grid-cols-2 md:grid-cols-4 gap-3 text-sm">
                                    <div class="rounded-lg border border-zinc-700 bg-zinc-800/50 p-3"><p class="text-xs text-stone-400">Ombro (cm)</p><p class="mt-1 font-semibold text-stone-100" x-text="fmtCirc(data.ombro)"></p></div>
                                    <div class="rounded-lg border border-zinc-700 bg-zinc-800/50 p-3"><p class="text-xs text-stone-400">Tórax (cm)</p><p class="mt-1 font-semibold text-stone-100" x-text="fmtCirc(data.torax)"></p></div>
                                    <div class="rounded-lg border border-zinc-700 bg-zinc-800/50 p-3"><p class="text-xs text-stone-400">Cintura (cm)</p><p class="mt-1 font-semibold text-stone-100" x-text="fmtCirc(data.waist)"></p></div>
                                    <div class="rounded-lg border border-zinc-700 bg-zinc-800/50 p-3"><p class="text-xs text-stone-400">Abdômen (cm)</p><p class="mt-1 font-semibold text-stone-100" x-text="fmtCirc(data.abdomen)"></p></div>
                                    <div class="rounded-lg border border-zinc-700 bg-zinc-800/50 p-3"><p class="text-xs text-stone-400">Abdômen inferior (cm)</p><p class="mt-1 font-semibold text-stone-100" x-text="fmtCirc(data.abdomen_inferior)"></p></div>
                                    <div class="rounded-lg border border-zinc-700 bg-zinc-800/50 p-3"><p class="text-xs text-stone-400">Quadril (cm)</p><p class="mt-1 font-semibold text-stone-100" x-text="fmtCirc(data.hips)"></p></div>
                                    <div class="rounded-lg border border-zinc-700 bg-zinc-800/50 p-3"><p class="text-xs text-stone-400">Coxa proximal D (cm)</p><p class="mt-1 font-semibold text-stone-100" x-text="fmtCirc(data.right_thigh_proximal)"></p></div>
                                    <div class="rounded-lg border border-zinc-700 bg-zinc-800/50 p-3"><p class="text-xs text-stone-400">Coxa medial D (cm)</p><p class="mt-1 font-semibold text-stone-100" x-text="fmtCirc(data.right_thigh_medial)"></p></div>
                                    <div class="rounded-lg border border-zinc-700 bg-zinc-800/50 p-3"><p class="text-xs text-stone-400">Coxa distal D (cm)</p><p class="mt-1 font-semibold text-stone-100" x-text="fmtCirc(data.right_thigh_distal)"></p></div>
                                    <div class="rounded-lg border border-zinc-700 bg-zinc-800/50 p-3"><p class="text-xs text-stone-400">Coxa proximal E (cm)</p><p class="mt-1 font-semibold text-stone-100" x-text="fmtCirc(data.left_thigh_proximal)"></p></div>
                                    <div class="rounded-lg border border-zinc-700 bg-zinc-800/50 p-3"><p class="text-xs text-stone-400">Coxa medial E (cm)</p><p class="mt-1 font-semibold text-stone-100" x-text="fmtCirc(data.left_thigh_medial)"></p></div>
                                    <div class="rounded-lg border border-zinc-700 bg-zinc-800/50 p-3"><p class="text-xs text-stone-400">Coxa distal E (cm)</p><p class="mt-1 font-semibold text-stone-100" x-text="fmtCirc(data.left_thigh_distal)"></p></div>
                                    <div class="rounded-lg border border-zinc-700 bg-zinc-800/50 p-3"><p class="text-xs text-stone-400">Panturrilha D (cm)</p><p class="mt-1 font-semibold text-stone-100" x-text="fmtCirc(data.right_calf)"></p></div>
                                    <div class="rounded-lg border border-zinc-700 bg-zinc-800/50 p-3"><p class="text-xs text-stone-400">Panturrilha E (cm)</p><p class="mt-1 font-semibold text-stone-100" x-text="fmtCirc(data.left_calf)"></p></div>
                                    <div class="rounded-lg border border-zinc-700 bg-zinc-800/50 p-3"><p class="text-xs text-stone-400">Braço relaxado D (cm)</p><p class="mt-1 font-semibold text-stone-100" x-text="fmtCirc(data.right_arm)"></p></div>
                                    <div class="rounded-lg border border-zinc-700 bg-zinc-800/50 p-3"><p class="text-xs text-stone-400">Braço contraído D (cm)</p><p class="mt-1 font-semibold text-stone-100" x-text="fmtCirc(data.right_arm_contracted)"></p></div>
                                    <div class="rounded-lg border border-zinc-700 bg-zinc-800/50 p-3"><p class="text-xs text-stone-400">Braço relaxado E (cm)</p><p class="mt-1 font-semibold text-stone-100" x-text="fmtCirc(data.left_arm)"></p></div>
                                    <div class="rounded-lg border border-zinc-700 bg-zinc-800/50 p-3"><p class="text-xs text-stone-400">Braço contraído E (cm)</p><p class="mt-1 font-semibold text-stone-100" x-text="fmtCirc(data.left_arm_contracted)"></p></div>
                                    <div class="rounded-lg border border-zinc-700 bg-zinc-800/50 p-3"><p class="text-xs text-stone-400">Antebraço D (cm)</p><p class="mt-1 font-semibold text-stone-100" x-text="fmtCirc(data.right_forearm)"></p></div>
                                    <div class="rounded-lg border border-zinc-700 bg-zinc-800/50 p-3"><p class="text-xs text-stone-400">Antebraço E (cm)</p><p class="mt-1 font-semibold text-stone-100" x-text="fmtCirc(data.left_forearm)"></p></div>
                                </div>
                            </div>

                            <!-- Anamnese -->
                            <div>
                                <h4 class="text-sm font-bold text-teal-300 mb-2 border-b border-zinc-700 pb-1">Anamnese & Saúde</h4>
                                <div class="grid grid-cols-1 md:grid-cols-2 gap-4 text-sm bg-zinc-800/60 p-3 rounded-lg border border-zinc-700">
                                    <div><span class="font-bold text-stone-200">Lesões:</span> <span x-text="data.injuries" class="text-stone-300"></span></div>
                                    <div><span class="font-bold text-stone-200">Dores:</span> <span x-text="data.pain_points" class="text-stone-300"></span></div>
                                    <div><span class="font-bold text-stone-200">Cirurgias:</span> <span x-text="data.surgeries" class="text-stone-300"></span></div>
                                    <div><span class="font-bold text-stone-200">Medicamentos:</span> <span x-text="data.medications" class="text-stone-300"></span></div>
                                </div>
                            </div>

                            <!-- Cálculos de Composição Corporal -->
                            <div x-show="data.guedes_fat_pct || data.pollock3_fat_pct || data.pollock7_fat_pct">
                                <h4 class="text-sm font-bold text-teal-300 mb-2 border-b border-zinc-700 pb-1">📊 Resultados dos Cálculos de Composição</h4>
                                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                    <!-- GUEDES -->
                                    <div x-show="data.guedes_fat_pct" class="bg-zinc-800/60 border border-zinc-700 rounded-lg p-3">
                                        <h5 class="text-xs font-bold text-teal-300 mb-2">GUEDES (3 Dobras)</h5>
                                        <div class="text-xs space-y-1">
                                            <div><span class="text-stone-400">Densidade:</span> <span class="font-mono font-bold text-stone-100" x-text="data.guedes_density ? parseFloat(data.guedes_density).toFixed(4) : '-'"></span> g/ml</div>
                                            <div><span class="text-stone-400">% Gordura:</span> <span class="font-mono font-bold text-teal-200" x-text="data.guedes_fat_pct ? parseFloat(data.guedes_fat_pct).toFixed(2) : '-'"></span> %</div>
                                            <div><span class="text-stone-400">Massa Gordura:</span> <span class="font-mono font-bold text-stone-100" x-text="data.guedes_fat_mass ? parseFloat(data.guedes_fat_mass).toFixed(2) : '-'"></span> kg</div>
                                            <div><span class="text-stone-400">Massa Livre:</span> <span class="font-mono font-bold text-stone-100" x-text="data.guedes_lean_mass ? parseFloat(data.guedes_lean_mass).toFixed(2) : '-'"></span> kg</div>
                                        </div>
                                    </div>

                                    <!-- POLLOCK 3 -->
                                    <div x-show="data.pollock3_fat_pct" class="bg-zinc-800/60 border border-zinc-700 rounded-lg p-3">
                                        <h5 class="text-xs font-bold text-teal-300 mb-2">POLLOCK 3</h5>
                                        <div class="text-xs space-y-1">
                                            <div><span class="text-stone-400">Densidade:</span> <span class="font-mono font-bold text-stone-100" x-text="data.pollock3_density ? parseFloat(data.pollock3_density).toFixed(4) : '-'"></span> g/ml</div>
                                            <div><span class="text-stone-400">% Gordura:</span> <span class="font-mono font-bold text-teal-200" x-text="data.pollock3_fat_pct ? parseFloat(data.pollock3_fat_pct).toFixed(2) : '-'"></span> %</div>
                                            <div><span class="text-stone-400">Massa Gordura:</span> <span class="font-mono font-bold text-stone-100" x-text="data.pollock3_fat_mass ? parseFloat(data.pollock3_fat_mass).toFixed(2) : '-'"></span> kg</div>
                                            <div><span class="text-stone-400">Massa Livre:</span> <span class="font-mono font-bold text-stone-100" x-text="data.pollock3_lean_mass ? parseFloat(data.pollock3_lean_mass).toFixed(2) : '-'"></span> kg</div>
                                        </div>
                                    </div>

                                    <!-- POLLOCK 7 -->
                                    <div x-show="data.pollock7_fat_pct" class="bg-zinc-800/60 border border-zinc-700 rounded-lg p-3">
                                        <h5 class="text-xs font-bold text-teal-300 mb-2">POLLOCK 7 (Mais Preciso)</h5>
                                        <div class="text-xs space-y-1">
                                            <div><span class="text-stone-400">Densidade:</span> <span class="font-mono font-bold text-stone-100" x-text="data.pollock7_density ? parseFloat(data.pollock7_density).toFixed(4) : '-'"></span> g/ml</div>
                                            <div><span class="text-stone-400">% Gordura:</span> <span class="font-mono font-bold text-teal-200" x-text="data.pollock7_fat_pct ? parseFloat(data.pollock7_fat_pct).toFixed(2) : '-'"></span> %</div>
                                            <div><span class="text-stone-400">Massa Gordura:</span> <span class="font-mono font-bold text-stone-100" x-text="data.pollock7_fat_mass ? parseFloat(data.pollock7_fat_mass).toFixed(2) : '-'"></span> kg</div>
                                            <div><span class="text-stone-400">Massa Livre:</span> <span class="font-mono font-bold text-stone-100" x-text="data.pollock7_lean_mass ? parseFloat(data.pollock7_lean_mass).toFixed(2) : '-'"></span> kg</div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Tabela de Referência de Classificação de Gordura -->
                            @php
                                $genderValue = strtolower((string) ($student->gender ?? ''));
                                $isMaleGender = str_contains($genderValue, 'masc') || $genderValue === 'm' || $genderValue === 'male';
                            @endphp
                            <div>
                                <h4 class="text-sm font-bold text-teal-300 mb-3 border-b border-zinc-700 pb-1">📋 Classificação do Percentual de Gordura</h4>

                                <!-- Tabela Mulheres -->
                                @if(!$isMaleGender)
                                <div class="overflow-x-auto">
                                    <table class="w-full text-xs border-collapse">
                                        <thead>
                                            <tr class="bg-teal-950/30 border-b border-teal-800/40">
                                                <th class="border border-zinc-700 px-2 py-2 text-left font-bold text-stone-100">Classificação</th>
                                                <th class="border border-zinc-700 px-2 py-2 text-center font-bold text-stone-100">18-25</th>
                                                <th class="border border-zinc-700 px-2 py-2 text-center font-bold text-stone-100">26-35</th>
                                                <th class="border border-zinc-700 px-2 py-2 text-center font-bold text-stone-100">36-45</th>
                                                <th class="border border-zinc-700 px-2 py-2 text-center font-bold text-stone-100">46-55</th>
                                                <th class="border border-zinc-700 px-2 py-2 text-center font-bold text-stone-100">56-65</th>
                                            </tr>
                                        </thead>
                                        <tbody class="text-stone-300">
                                            <tr class="border-b border-zinc-700 bg-zinc-800/40"><td class="border border-zinc-700 px-2 py-2 font-semibold text-stone-200">Competitivo</td><td class="border border-zinc-700 px-2 py-2 text-center">8 a 12%</td><td class="border border-zinc-700 px-2 py-2 text-center">8 a 12%</td><td class="border border-zinc-700 px-2 py-2 text-center">8 a 12%</td><td class="border border-zinc-700 px-2 py-2 text-center">8 a 12%</td><td class="border border-zinc-700 px-2 py-2 text-center">8 a 12%</td></tr>
                                            <tr class="border-b border-gray-700 bg-gray-800/20"><td class="border border-gray-700 px-2 py-2 font-semibold text-slate-300">Excelente</td><td class="border border-gray-700 px-2 py-2 text-center">13 a 16%</td><td class="border border-gray-700 px-2 py-2 text-center">14 a 16%</td><td class="border border-gray-700 px-2 py-2 text-center">16 a 19%</td><td class="border border-gray-700 px-2 py-2 text-center">17 a 21%</td><td class="border border-gray-700 px-2 py-2 text-center">18 a 22%</td></tr>
                                            <tr class="border-b border-gray-700 bg-gray-800/40"><td class="border border-gray-700 px-2 py-2 font-semibold text-slate-300">Bom</td><td class="border border-gray-700 px-2 py-2 text-center">17 a 19%</td><td class="border border-gray-700 px-2 py-2 text-center">18 a 20%</td><td class="border border-gray-700 px-2 py-2 text-center">20 a 23%</td><td class="border border-gray-700 px-2 py-2 text-center">23 a 25%</td><td class="border border-gray-700 px-2 py-2 text-center">24 a 26%</td></tr>
                                            <tr class="border-b border-gray-700 bg-gray-800/20"><td class="border border-gray-700 px-2 py-2 font-semibold text-slate-300">Acima da Média</td><td class="border border-gray-700 px-2 py-2 text-center">20 a 22%</td><td class="border border-gray-700 px-2 py-2 text-center">21 a 23%</td><td class="border border-gray-700 px-2 py-2 text-center">24 a 26%</td><td class="border border-gray-700 px-2 py-2 text-center">26 a 28%</td><td class="border border-gray-700 px-2 py-2 text-center">27 a 29%</td></tr>
                                            <tr class="border-b border-gray-700 bg-gray-800/40"><td class="border border-gray-700 px-2 py-2 font-semibold text-slate-300">Média</td><td class="border border-gray-700 px-2 py-2 text-center">23 a 25%</td><td class="border border-gray-700 px-2 py-2 text-center">24 a 25%</td><td class="border border-gray-700 px-2 py-2 text-center">27 a 29%</td><td class="border border-gray-700 px-2 py-2 text-center">29 a 31%</td><td class="border border-gray-700 px-2 py-2 text-center">30 a 32%</td></tr>
                                            <tr class="border-b border-gray-700 bg-gray-800/20"><td class="border border-gray-700 px-2 py-2 font-semibold text-slate-300">Abaixo da Média</td><td class="border border-gray-700 px-2 py-2 text-center">26 a 28%</td><td class="border border-gray-700 px-2 py-2 text-center">27 a 29%</td><td class="border border-gray-700 px-2 py-2 text-center">30 a 32%</td><td class="border border-gray-700 px-2 py-2 text-center">32 a 34%</td><td class="border border-gray-700 px-2 py-2 text-center">33 a 35%</td></tr>
                                            <tr class="border-b border-gray-700 bg-gray-800/40"><td class="border border-gray-700 px-2 py-2 font-semibold text-slate-300">Ruim</td><td class="border border-gray-700 px-2 py-2 text-center">29 a 31%</td><td class="border border-gray-700 px-2 py-2 text-center">31 a 33%</td><td class="border border-gray-700 px-2 py-2 text-center">33 a 36%</td><td class="border border-gray-700 px-2 py-2 text-center">35 a 38%</td><td class="border border-gray-700 px-2 py-2 text-center">36 a 38%</td></tr>
                                            <tr class="border-zinc-700 bg-zinc-800/20"><td class="border border-zinc-700 px-2 py-2 font-semibold text-stone-200">Muito Ruim</td><td class="border border-zinc-700 px-2 py-2 text-center">&gt;31%</td><td class="border border-zinc-700 px-2 py-2 text-center">&gt;33%</td><td class="border border-zinc-700 px-2 py-2 text-center">&gt;36%</td><td class="border border-zinc-700 px-2 py-2 text-center">&gt;38%</td><td class="border border-zinc-700 px-2 py-2 text-center">&gt;38%</td></tr>
                                        </tbody>
                                    </table>
                                </div>
                                @endif

                                <!-- Tabela Homens -->
                                @if($isMaleGender)
                                <div class="overflow-x-auto">
                                    <table class="w-full text-xs border-collapse">
                                        <thead>
                                            <tr class="bg-teal-950/30 border-b border-teal-800/40">
                                                <th class="border border-zinc-700 px-2 py-2 text-left font-bold text-stone-100">Classificação</th>
                                                <th class="border border-zinc-700 px-2 py-2 text-center font-bold text-stone-100">18-25</th>
                                                <th class="border border-zinc-700 px-2 py-2 text-center font-bold text-stone-100">26-35</th>
                                                <th class="border border-zinc-700 px-2 py-2 text-center font-bold text-stone-100">36-45</th>
                                                <th class="border border-zinc-700 px-2 py-2 text-center font-bold text-stone-100">46-55</th>
                                                <th class="border border-zinc-700 px-2 py-2 text-center font-bold text-stone-100">56-65</th>
                                            </tr>
                                        </thead>
                                        <tbody class="text-stone-300">
                                            <tr class="border-b border-gray-700 bg-gray-800/40"><td class="border border-gray-700 px-2 py-2 font-semibold text-slate-300">Competitivo</td><td class="border border-gray-700 px-2 py-2 text-center">4 a 6%</td><td class="border border-gray-700 px-2 py-2 text-center">4 a 6%</td><td class="border border-gray-700 px-2 py-2 text-center">4 a 6%</td><td class="border border-gray-700 px-2 py-2 text-center">4 a 6%</td><td class="border border-gray-700 px-2 py-2 text-center">4 a 6%</td></tr>
                                            <tr class="border-b border-gray-700 bg-gray-800/20"><td class="border border-gray-700 px-2 py-2 font-semibold text-slate-300">Excelente</td><td class="border border-gray-700 px-2 py-2 text-center">4 a 6%</td><td class="border border-gray-700 px-2 py-2 text-center">8 a 11%</td><td class="border border-gray-700 px-2 py-2 text-center">10 a 14%</td><td class="border border-gray-700 px-2 py-2 text-center">12 a 16%</td><td class="border border-gray-700 px-2 py-2 text-center">13 a 18%</td></tr>
                                            <tr class="border-b border-gray-700 bg-gray-800/40"><td class="border border-gray-700 px-2 py-2 font-semibold text-slate-300">Bom</td><td class="border border-gray-700 px-2 py-2 text-center">8 a 10%</td><td class="border border-gray-700 px-2 py-2 text-center">12 a 15%</td><td class="border border-gray-700 px-2 py-2 text-center">16 a 18%</td><td class="border border-gray-700 px-2 py-2 text-center">18 a 20%</td><td class="border border-gray-700 px-2 py-2 text-center">20 a 21%</td></tr>
                                            <tr class="border-b border-gray-700 bg-gray-800/20"><td class="border border-gray-700 px-2 py-2 font-semibold text-slate-300">Acima da Média</td><td class="border border-gray-700 px-2 py-2 text-center">12 a 13%</td><td class="border border-gray-700 px-2 py-2 text-center">16 a 18%</td><td class="border border-gray-700 px-2 py-2 text-center">19 a 21%</td><td class="border border-gray-700 px-2 py-2 text-center">21 a 23%</td><td class="border border-gray-700 px-2 py-2 text-center">22 a 23%</td></tr>
                                            <tr class="border-b border-gray-700 bg-gray-800/40"><td class="border border-gray-700 px-2 py-2 font-semibold text-slate-300">Média</td><td class="border border-gray-700 px-2 py-2 text-center">14 a 16%</td><td class="border border-gray-700 px-2 py-2 text-center">18 a 20%</td><td class="border border-gray-700 px-2 py-2 text-center">21 a 23%</td><td class="border border-gray-700 px-2 py-2 text-center">24 a 25%</td><td class="border border-gray-700 px-2 py-2 text-center">24 a 25%</td></tr>
                                            <tr class="border-b border-gray-700 bg-gray-800/20"><td class="border border-gray-700 px-2 py-2 font-semibold text-slate-300">Abaixo da Média</td><td class="border border-gray-700 px-2 py-2 text-center">17 a 20%</td><td class="border border-gray-700 px-2 py-2 text-center">22 a 24%</td><td class="border border-gray-700 px-2 py-2 text-center">24 a 25%</td><td class="border border-gray-700 px-2 py-2 text-center">26 a 27%</td><td class="border border-gray-700 px-2 py-2 text-center">26 a 27%</td></tr>
                                            <tr class="border-b border-gray-700 bg-gray-800/40"><td class="border border-gray-700 px-2 py-2 font-semibold text-slate-300">Ruim</td><td class="border border-gray-700 px-2 py-2 text-center">20 a 24%</td><td class="border border-gray-700 px-2 py-2 text-center">20 a 24%</td><td class="border border-gray-700 px-2 py-2 text-center">27 a 29%</td><td class="border border-gray-700 px-2 py-2 text-center">28 a 30%</td><td class="border border-gray-700 px-2 py-2 text-center">28 a 30%</td></tr>
                                            <tr class="border-gray-700 bg-gray-800/20"><td class="border border-gray-700 px-2 py-2 font-semibold text-slate-300">Muito Ruim</td><td class="border border-gray-700 px-2 py-2 text-center">26 a 36%</td><td class="border border-gray-700 px-2 py-2 text-center">28 a 36%</td><td class="border border-gray-700 px-2 py-2 text-center">30 a 39%</td><td class="border border-gray-700 px-2 py-2 text-center">32 a 38%</td><td class="border border-gray-700 px-2 py-2 text-center">32 a 38%</td></tr>
                                        </tbody>
                                    </table>
                                </div>
                                @endif
                            </div>

                            <!-- Observações -->
                            <div>
                                <h4 class="text-sm font-bold text-teal-300 mb-1">Observações Gerais</h4>
                                <p class="text-sm text-stone-300 italic bg-zinc-800/60 p-2 rounded-lg border border-zinc-700" x-text="data.notes"></p>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="mt-5 sm:mt-6">
                    <button type="button" class="inline-flex justify-center w-full rounded-md border border-zinc-600 shadow-sm px-4 py-2 bg-zinc-700 text-base font-medium text-stone-100 hover:bg-zinc-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-offset-zinc-900 focus:ring-teal-600 sm:text-sm transition-all duration-300" @click="open = false">
                        Fechar
                    </button>
                </div>
            </div>
        </div>

    </div>

    <!-- Modal de Fotos da Avaliação -->
        <div x-data="{ open: false, data: { date: '', photos: [] }, zoomOpen: false, zoomPhoto: null }"
            @open-measurement-photos-modal.window="open = true; data = $event.detail || { date: '', photos: [] }; zoomOpen = false; zoomPhoto = null"
                @keydown.escape.window="if (zoomOpen) { zoomOpen = false } else { open = false }"
         x-show="open"
         x-cloak
         class="stu-dark fixed inset-0"
         style="z-index: 5100;"
         aria-labelledby="photos-modal-title" role="dialog" aria-modal="true">
        <div class="absolute inset-0 bg-black/80" style="z-index: 1;" @click="open = false"></div>

        <div class="absolute inset-0 flex items-center justify-center p-2 sm:p-4" style="z-index: 10;">
            <div :class="zoomOpen ? 'opacity-35' : 'opacity-100'" class="relative w-full max-w-4xl h-[94vh] sm:h-auto sm:max-h-[90vh] bg-zinc-900 border border-zinc-700 rounded-xl p-3 sm:p-6 shadow-xl overflow-hidden flex flex-col transition-opacity duration-200">
                <div class="sticky top-0 z-10 bg-zinc-900 pb-3 mb-3 border-b border-zinc-700 flex items-center justify-between">
                    <h3 class="text-lg font-bold text-stone-100" id="photos-modal-title">
                        Fotos da Avaliação (<span x-text="data.date"></span>)
                    </h3>
                    <button type="button" @click="open = false" class="px-3 py-1.5 rounded-md border border-zinc-600 text-sm text-gray-200 hover:bg-zinc-800">Fechar</button>
                </div>

                <div x-show="(data.photos || []).length > 0" class="flex-1 overflow-hidden pr-1">
                    <div class="grid" style="grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 0.35rem; align-content: start;">
                    <template x-for="(photo, idx) in (data.photos || [])" :key="idx">
                        <button type="button" @click="zoomPhoto = photo; zoomOpen = true" class="block w-full text-left bg-zinc-800/60 border border-zinc-700 rounded-md p-0.5 hover:border-indigo-500 transition-colors cursor-zoom-in" style="touch-action: manipulation;" :title="photo.label">
                            <img :src="photo.url" :alt="photo.label" class="w-full object-cover rounded-sm bg-zinc-950" style="aspect-ratio: 1 / 1; display: block;">
                        </button>
                    </template>
                    </div>
                </div>

                <p x-show="(data.photos || []).length === 0" class="text-sm text-gray-400">Nenhuma imagem disponível para esta avaliação.</p>

                <div class="sticky bottom-0 z-10 bg-zinc-900 pt-3 mt-3 border-t border-zinc-700">
                    <button type="button" class="inline-flex justify-center w-full rounded-md border border-zinc-600 shadow-sm px-4 py-2 bg-zinc-700 text-base font-medium text-stone-100 hover:bg-zinc-600 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-offset-zinc-900 focus:ring-teal-600 sm:text-sm transition-all duration-300" @click="open = false">
                        Fechar
                    </button>
                </div>
            </div>
        </div>

        <!-- Zoom da Imagem — fora do container com opacity-35 para não herdar transparência -->
        <div x-show="zoomOpen" x-cloak class="absolute inset-0 flex items-center justify-center p-4 bg-black/90" style="z-index: 5200;"
             @click.self="zoomOpen = false"
             x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
             x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100" x-transition:leave-end="opacity-0">
            <div class="w-full max-w-4xl"
                 x-transition:enter="ease-out duration-200" x-transition:enter-start="opacity-0 scale-95" x-transition:enter-end="opacity-100 scale-100"
                 x-transition:leave="ease-in duration-150" x-transition:leave-start="opacity-100 scale-100" x-transition:leave-end="opacity-0 scale-95">
                <div class="flex items-center justify-between mb-3">
                    <p class="text-sm text-indigo-300 font-medium" x-text="zoomPhoto?.label || 'Imagem'"></p>
                    <button type="button" @click="zoomOpen = false" class="text-gray-300 hover:text-white text-xl leading-none">✕</button>
                </div>
                <img :src="zoomPhoto?.url" :alt="zoomPhoto?.label || 'Imagem ampliada'" class="w-full max-h-[85vh] object-contain rounded-lg border border-zinc-700">
            </div>
        </div>
    </div>

    <script>
        (function () {
            const photoTrigger = document.getElementById('student-photo-trigger');
            const photoInput = document.getElementById('student-profile-photo-input');
            const photoForm = document.getElementById('student-photo-form');

            if (photoTrigger && photoInput && photoForm) {
                photoTrigger.addEventListener('click', function () {
                    photoInput.click();
                });

                photoInput.addEventListener('change', function () {
                    if (photoInput.files && photoInput.files[0]) {
                        photoForm.submit();
                    }
                });
            }
        })();

        function openMeasurementPhotosModal(measurementId) {
            const payloadElement = document.getElementById(`photos-payload-${measurementId}`);
            if (!payloadElement) {
                return;
            }

            try {
                const payload = JSON.parse(payloadElement.textContent || '{}');
                window.dispatchEvent(new CustomEvent('open-measurement-photos-modal', { detail: payload }));
            } catch (error) {
                console.error('Erro ao abrir modal de fotos:', error);
            }
        }
    </script>

</div>
@endsection
