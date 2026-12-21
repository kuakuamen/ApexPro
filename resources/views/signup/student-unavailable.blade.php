<!DOCTYPE html>
<html lang="pt-BR">
<head>
    @include('signup._head')
    <title>Cadastro indisponível</title>
</head>
<body class="bg-[#f6f6fb] text-[#0b0b12] min-h-screen">
@include('signup._personal')
<div class="max-w-xl mx-auto px-4 pb-10 -mt-12 relative">
    <div class="apx-card px-6 py-6">
        <h1 class="text-xl font-extrabold tracking-tight">Cadastro indisponível</h1>
        <p class="text-slate-600 text-sm mt-2">{{ $reason }} Fale com {{ $personal->name }} para fazer seu cadastro.</p>
    </div>
</div>
</body>
</html>
