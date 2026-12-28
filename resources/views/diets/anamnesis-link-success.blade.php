<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Anamnese enviada</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Montserrat', system-ui, sans-serif; -webkit-font-smoothing: antialiased; }
        .apx-bar { height: 5px; background: linear-gradient(90deg, #22d3ee, #6366f1 50%, #a855f7); }
        .apx-brand { display: inline-flex; align-items: center; gap: 9px; font-weight: 800; font-size: 18px; letter-spacing: -.02em; color: #0b0b12; }
        .apx-brand i { width: 30px; height: 30px; border-radius: 9px; background: linear-gradient(135deg, #22d3ee, #6366f1 50%, #a855f7); display: grid; place-items: center; }
        .apx-brand i img { width: 64%; height: 64%; }
        .apx-brand b { background: linear-gradient(135deg, #22d3ee, #6366f1 50%, #a855f7); -webkit-background-clip: text; background-clip: text; color: transparent; }
        .apx-btn { background: linear-gradient(135deg, #22d3ee, #6366f1 50%, #a855f7); color: #fff; border-radius: 999px; box-shadow: 0 12px 30px -10px rgba(99,102,241,.65); }
        input[type=checkbox] { accent-color: #7c3aed; width: 16px; height: 16px; }
        input:focus, select:focus, textarea:focus { outline: none; border-color: #8b5cf6 !important; box-shadow: 0 0 0 4px rgba(139,92,246,.12); }
    </style>
    <link rel="stylesheet" href="{{ asset('css/ano-novo.css') }}?v=1">{{-- enfeite de Ano Novo na logo --}}
</head>
<body class="bg-[#f6f6fb] text-[#0b0b12] min-h-screen">
<div class="apx-bar"></div>
    <div class="max-w-xl mx-auto px-4 py-12">
    <div class="mb-5"><span class="apx-brand"><i><img src="{{ asset('img/apex-a-branco.svg') }}" alt=""></i><span>Apex<b>Pro</b></span></span></div>
        <div class="bg-white border border-[#e7e6f0] rounded-3xl shadow-[0_12px_32px_-14px_rgba(16,12,40,.18)] overflow-hidden">
            <div class="px-6 py-6 border-b border-[#e7e6f0]">
                <h1 class="text-2xl font-extrabold tracking-tight">Respostas enviadas com sucesso</h1>
                <p class="text-slate-600 text-sm mt-2">
                    Obrigado, <strong>{{ $student->name }}</strong>. Sua anamnese nutricional foi enviada para <strong>{{ $professional->name }}</strong>.
                </p>
            </div>

            <div class="px-6 py-6 space-y-4">
                <div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">
                    O profissional já pode usar suas respostas para montar o plano alimentar.
                </div>

                <p class="text-xs text-slate-500">
                    Este formulário pode expirar conforme o prazo definido no link compartilhado.
                </p>
            </div>
        </div>
    </div>
</body>
</html>
