<!DOCTYPE html>
<html lang="pt-BR">
<head>
    @include('signup._head')
    <title>Cadastro concluído</title>
</head>
<body class="apx-page text-[#0b0b12] min-h-screen">
@php
    $first = \Illuminate\Support\Str::of($student->name)->explode(' ')->first();
    $pFirst = $personal ? \Illuminate\Support\Str::of($personal->name)->explode(' ')->first() : 'seu personal';
@endphp
@include('signup._personal')
<div class="max-w-xl mx-auto px-4 pb-10 -mt-12 relative">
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
            @if($whatsapp)
                <div class="space-y-2">
                    <a href="{{ $whatsapp }}" target="_blank" rel="noopener" class="flex items-center justify-center gap-2 rounded-full py-4 px-4 font-bold text-white" style="background:#128c4a;">
                        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><path d="M12.04 2a9.9 9.9 0 0 0-8.5 15L2 22l5.14-1.5A9.9 9.9 0 1 0 12.04 2Zm0 1.8a8.1 8.1 0 0 1 0 16.2 8 8 0 0 1-4.1-1.13l-.3-.17-3.04.89.9-2.95-.2-.31A8.1 8.1 0 0 1 12.04 3.8ZM8.6 7.3c-.2 0-.5.07-.77.36-.26.3-1 .98-1 2.38s1.02 2.76 1.17 2.95c.14.19 2 3.05 4.85 4.28 2.4 1 2.9.8 3.42.75.52-.05 1.69-.69 1.93-1.36.24-.66.24-1.23.17-1.35-.07-.12-.26-.19-.55-.33-.28-.15-1.69-.84-1.95-.93-.26-.1-.45-.14-.64.14-.19.29-.74.93-.9 1.12-.17.19-.34.21-.62.07-.29-.14-1.2-.44-2.3-1.42a8.6 8.6 0 0 1-1.58-1.97c-.17-.29-.02-.44.12-.58l.43-.5c.14-.17.19-.29.28-.48.1-.19.05-.36-.02-.5-.07-.15-.64-1.55-.88-2.12-.23-.55-.47-.48-.64-.49Z"/></svg>
                        Avisar {{ $pFirst }} no WhatsApp
                    </a>
                    <p class="text-xs text-slate-500 text-center">A mensagem já vai pronta com o resumo do cadastro. É só enviar.</p>
                </div>
            @endif
            <a href="{{ route('student.dashboard') }}" class="apx-btn block text-center py-4 font-bold">Abrir o app</a>
        </div>
    </div>
</div>
</body>
</html>
