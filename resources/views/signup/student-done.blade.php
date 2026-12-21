<!DOCTYPE html>
<html lang="pt-BR">
<head>
    @include('signup._head')
    <title>Cadastro concluído</title>
</head>
<body class="bg-[#f6f6fb] text-[#0b0b12] min-h-screen">
<div class="apx-bar"></div>
@php
    $first = \Illuminate\Support\Str::of($student->name)->explode(' ')->first();
    $pFirst = $personal ? \Illuminate\Support\Str::of($personal->name)->explode(' ')->first() : 'seu personal';
@endphp
<div class="max-w-xl mx-auto px-4 py-10">
    @include('signup._personal')
    <div class="apx-card overflow-hidden">
        <div class="px-6 py-6 border-b border-[#e7e6f0]">
            <span class="w-12 h-12 rounded-full bg-emerald-100 text-emerald-600 grid place-items-center mb-3">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
            </span>
            <h1 class="text-2xl font-extrabold tracking-tight">Pronto, {{ $first }}!</h1>
            <p class="text-slate-600 text-sm mt-1">Seu cadastro foi feito e você já está dentro do app.</p>
        </div>
        <div class="px-6 py-6 space-y-4">
            @if($payError)
                <div class="rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
                    Não conseguimos abrir o pagamento agora ({{ $payError }}). Você pode pagar depois em <strong>Financeiro</strong>, dentro do app, ou combinar com {{ $pFirst }}.
                </div>
            @endif
            @if($sp)
                <div class="rounded-xl border border-[#e7e6f0] px-4 py-3 text-sm">
                    <p class="text-slate-500 text-xs">Seu plano</p>
                    <p class="font-bold">{{ $sp->financialPlan?->name }} · R$ {{ number_format($sp->amount(), 2, ',', '.') }}</p>
                    @unless($payError)
                        <p class="text-slate-600 mt-1">Combine o pagamento da primeira mensalidade com {{ $pFirst }}. Assim que o pagamento for registrado, fica tudo em dia.</p>
                    @endunless
                </div>
            @endif
            <p class="text-sm text-slate-600">Para entrar depois, use o e-mail <strong>{{ $student->email }}</strong> e a senha que você criou.</p>
            <a href="{{ route('student.dashboard') }}" class="apx-btn block text-center py-4 font-bold">Abrir o app</a>
        </div>
    </div>
</div>
</body>
</html>
