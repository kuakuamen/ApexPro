{{-- Tema claro e estilos dos bonecos/cálculos das telas de avaliação (nova e editar). --}}
<style>
    /* Nova avaliação / editar avaliação no tema claro: troca as cores escuras do Tailwind só nesta página.
        */
    .med-lt { color: #14141c; }
    .med-lt .text-white:not(:is([class*="bg-black"],[class*="bg-indigo-5"],[class*="bg-indigo-6"],[class*="bg-indigo-7"],[class*="bg-gradient"],[class*="bg-red-5"],[class*="bg-red-6"],[class*="bg-green-5"],[class*="bg-green-6"],[class*="bg-emerald-5"],[class*="bg-emerald-6"],[class*="bg-purple-6"],[style*="gradient"]), :is([class*="bg-gradient"],[style*="gradient"],[class*="bg-indigo-6"]) *, .med-dark *) { color: #14141c; }
    .med-lt :is(.text-gray-200,.text-gray-300,.text-slate-300):not(.med-dark *) { color: #3b3b4f; }
    .med-lt .text-gray-400:not(.med-dark *) { color: #6b6b80; }
    .med-lt :is(.text-gray-500,.text-gray-600,.text-gray-700):not(.med-dark *) { color: #9a9ab0; }
    .med-lt :is(.text-indigo-400,.text-indigo-300):not(.med-dark *) { color: #6d28d9; }
    .med-lt :is(.text-purple-400,.text-purple-300):not(.med-dark *) { color: #7c3aed; }
    .med-lt :is(.text-teal-300,.text-teal-200):not(.med-dark *) { color: #0f766e; }
    .med-lt :is(.text-green-400,.text-emerald-400,.text-emerald-300,.text-green-500\/70) { color: #059669; }
    .med-lt :is(.text-red-400,.text-red-500\/70,.text-rose-300) { color: #e11d48; }
    .med-lt :is(.text-yellow-400,.text-amber-300) { color: #b45309; }
    .med-lt :is(.text-orange-300,.text-orange-400) { color: #c2410c; }

    .med-lt :is(.bg-gray-800\/50,.bg-gray-800\/40,.bg-gray-800,.bg-zinc-900,.bg-zinc-950,.bg-gray-900\/95):not(.med-dark *, .med-dark) { background-color: #fff; }
    .med-lt :is(.bg-gray-800\/30,.bg-gray-800\/20,.bg-zinc-800\/50,.bg-zinc-800\/60,.bg-gray-800\/60,.bg-gray-700\/50,.bg-zinc-800\/40,.bg-zinc-800\/20,.bg-zinc-800,.bg-gray-700\/30,.bg-gray-700\/50):not(.med-dark *) { background-color: #f7f7fb; }
    .med-lt :is(.bg-gray-900,.bg-gray-700):not(.med-dark *) { background-color: #fff; }
    .med-lt :is(.bg-gray-600,.bg-zinc-700,.bg-gray-600\/20):not(.med-dark *) { background-color: #eef0f5; }
    .med-lt :is(.bg-teal-950\/30,.bg-teal-900\/30) { background-color: #f0fdfa; }
    .med-lt .border-teal-800\/40 { border-color: #99f6e4; }
    .med-lt :is(.border-gray-700,.border-gray-600,.border-gray-800,.border-zinc-700,.border-zinc-700\/60,.border-zinc-700\/50,.border-zinc-600,.border-gray-700\/50,.border-gray-600\/30,.border-white\/10):not(.med-dark *) { border-color: #ececf3; }
    .med-lt :is(.divide-gray-700,.divide-gray-700\/50):not(.med-dark *) > :not([hidden]) ~ :not([hidden]) { border-color: #ececf3; }
    .med-lt :is(.shadow-xl,.shadow-2xl,.shadow-lg):not(.med-dark *) { box-shadow: 0 1px 2px rgba(20,20,40,.04), 0 10px 30px -18px rgba(20,20,40,.18); }
    .med-lt .ring-gray-800\/50 { --tw-ring-color: #fff; }
    .med-lt .backdrop-blur-md:not(.med-dark *) { backdrop-filter: none; }
    .med-lt :is(input,select,textarea):is(.bg-gray-900,.bg-gray-700):not(.med-dark *) { color: #14141c; border-color: #e2e2ea; }

    .med-lt :is(.hover\:bg-gray-700,.hover\:bg-gray-700\/30,.hover\:bg-gray-700\/50,.hover\:bg-gray-700\/20,.hover\:bg-zinc-800,.hover\:bg-zinc-700,.hover\:bg-zinc-600,.hover\:bg-zinc-800\/50,.hover\:bg-zinc-700\/80):not(.med-dark *):hover { background-color: #f3f0ff; }
    .med-lt .hover\:text-white:not(.med-dark *):not([class*="bg-black"]):hover { color: #6d28d9; }
    .med-lt .hover\:text-gray-300:not(.med-dark *):hover { color: #3b3b4f; }
    .med-lt :is(.hover\:border-gray-600,.hover\:border-gray-500):not(.med-dark *):hover { border-color: #d4d4de; }
    .med-lt .hover\:bg-indigo-600:hover { background-color: #7c3aed; color: #fff; }

    /* botões principais no degradê do ApexPro */
    .med-lt .bg-gradient-to-r.from-indigo-600 { background-image: linear-gradient(135deg, #22d3ee, #a855f7); box-shadow: 0 8px 20px -10px rgba(139,92,246,.6); }
    .med-lt .bg-gradient-to-br.from-indigo-500 { background-image: linear-gradient(135deg, #22d3ee, #a855f7); }
    .med-lt .bg-indigo-600:not(.med-dark *) { background-color: #8b5cf6; }
    .med-lt .hover\:bg-indigo-700:hover { background-color: #7c3aed; }
    .med-lt .border-indigo-500 { border-color: #8b5cf6; }
    .med-lt .border-purple-500 { border-color: #a855f7; }
    .med-lt .bg-purple-600\/30 { background-color: #f3e8ff; }
    .med-lt .bg-indigo-500\/10, .med-lt .group:hover .group-hover\:bg-indigo-500\/10 { background-color: #f5f3ff; }

    /* Comparativo com a avaliação anterior */
    .med-lt .bg-indigo-950\/20 { background-color: #faf8ff; }
    .med-lt :is(.border-indigo-500\/30,.border-indigo-500\/20) { border-color: #e9e3fd; }
    .med-lt .text-slate-200 { color: #14141c; }
    .med-lt .text-slate-300 { color: #3b3b4f; }
    .med-lt .text-slate-400 { color: #6b6b80; }
    .med-lt .text-slate-500 { color: #9a9ab0; }
    .med-lt .border-slate-700\/50 { border-color: #ececf3; }
    .med-lt .divide-slate-800\/50 > :not([hidden]) ~ :not([hidden]) { border-color: #ececf3; }
    .med-lt .bg-indigo-500\/15 { background-color: #ede9fe; }
    .med-lt .hover\:bg-indigo-900\/10:hover { background-color: #f3f0ff; }

    /* Bonecos de dobras e circunferências */
    .med-lt .bg-zinc-900 { background-color: #fff; }
    .med-lt :is(.text-stone-100,.text-stone-200) { color: #14141c; }
    .med-lt .ios-skinfold-track { background: #e2e2ea; box-shadow: none; }
    .med-lt .ios-skinfold-switch:checked + .ios-skinfold-track { background: #8b5cf6; }
    .md-card { background: #fff; border: 1px solid #ececf3; border-radius: 20px; padding: 18px 20px; color: #14141c; box-shadow: 0 1px 2px rgba(20,20,40,.04), 0 10px 30px -18px rgba(20,20,40,.18); }
    .md-head { display: flex; flex-wrap: wrap; align-items: flex-start; justify-content: space-between; gap: 8px 16px; margin-bottom: 14px; }
    .md-title { font-size: 17px; font-weight: 800; }
    .md-title span { font-size: 13px; font-weight: 600; color: #6b6b80; }
    .md-sub { font-size: 13px; color: #6b6b80; margin-top: 2px; }
    .md-count { font-size: 12.5px; color: #6b6b80; background: #f5f3ff; border-radius: 99px; padding: 5px 12px; white-space: nowrap; }
    .md-count b { color: #6d28d9; }
    .md-split { display: grid; grid-template-columns: minmax(0, 1.35fr) minmax(0, 1fr); gap: 20px; align-items: center; }
    .md-split-c { grid-template-columns: 230px minmax(0, 1fr); align-items: start; }
    @media (max-width: 860px) { .md-split, .md-split-c { grid-template-columns: 1fr; } .md-fig-c { max-width: 230px; margin: 0 auto; } }
    .md-figs { display: grid; grid-template-columns: 1fr 1fr; gap: 6px; background: linear-gradient(180deg, #fbfaff, #f6fbfe); border: 1px solid #f0eef8; border-radius: 16px; padding: 10px 6px 6px; }
    .md-figs figure, .md-fig-c { margin: 0; text-align: center; }
    .md-fig-c { background: linear-gradient(180deg, #fbfaff, #f6fbfe); border: 1px solid #f0eef8; border-radius: 16px; padding: 10px 8px 4px; position: sticky; top: 12px; }
    .md-figs figcaption { font-size: 11.5px; font-weight: 800; letter-spacing: .07em; text-transform: uppercase; color: #9a9ab0; margin-top: 2px; }
    .md-svg { width: 100%; height: auto; display: block; font-family: inherit; }
    .md-svg .md-side { font-size: 10px; fill: #9a9ab0; }

    .md-pt { cursor: pointer; }
    .md-pt .md-lead { fill: none; stroke: #c4b5fd; stroke-width: 1.2; stroke-dasharray: 3 2.5; }
    .md-pt .md-halo { fill: #8b5cf6; opacity: 0; transition: .15s; }
    .md-pt .md-core { fill: #fff; stroke: #8b5cf6; stroke-width: 2; transition: .15s; }
    .md-pt .md-lbl { font-size: 16px; font-weight: 700; fill: #3b3b4f; }
    .md-pt .md-val { font-weight: 800; fill: #059669; }
    .md-pt:hover .md-halo { opacity: .15; }
    .md-pt.ok .md-core { fill: #10b981; stroke: #10b981; }
    .md-pt.ok .md-lead { stroke: #6ee7b7; }
    .md-pt.on .md-halo { opacity: .25; }
    .md-pt.on .md-core { fill: #8b5cf6; stroke: #6d28d9; }
    .md-pt.on .md-lead { stroke: #8b5cf6; stroke-dasharray: none; }
    .md-pt.on .md-lbl { fill: #6d28d9; }

    .md-grid3 { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 10px; }
    @media (max-width: 520px) { .md-grid3 { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .md-field { display: block; border: 1px solid #ececf3; border-radius: 14px; padding: 8px 10px 6px; transition: .12s; cursor: text; }
    .md-field span { display: block; font-size: 12px; font-weight: 700; color: #6b6b80; }
    .md-field input, .md-ins input { width: 100%; border: 0; padding: 2px 0; font-size: 17px; font-weight: 800; color: #14141c; background: transparent; outline: none; box-shadow: none; }
    .md-field input::placeholder, .md-ins input::placeholder { color: #c9c9d6; font-weight: 600; font-size: 14px; }
    .md-field.ok { border-color: #a7f3d0; background: #f0fdf7; }
    .md-field.on { border-color: #8b5cf6; background: #faf8ff; box-shadow: 0 0 0 3px rgba(139,92,246,.15); }
    .md-field.on span { color: #6d28d9; }
    .md-sum { display: flex; align-items: center; justify-content: space-between; margin-top: 12px; padding: 12px 14px; border-radius: 14px; background: linear-gradient(135deg, rgba(34,211,238,.1), rgba(168,85,247,.12)); }
    .md-sum span { font-size: 13px; font-weight: 700; color: #3b3b4f; }
    .md-sum b { font-size: 20px; font-weight: 800; color: #6d28d9; }
    .md-sum small { font-size: 12px; color: #6b6b80; }
    .md-tip { font-size: 12px; color: #9a9ab0; margin: 8px 2px 0; }

    .md-cpt { cursor: pointer; }
    .md-cpt .md-cline { stroke: #8b5cf6; stroke-width: 1.6; stroke-dasharray: 3 2.5; stroke-opacity: .6; }
    .md-cpt .md-cdot { fill: #fff; stroke: #8b5cf6; stroke-width: 1.5; transition: .15s; }
    .md-cpt .md-cnum { font-size: 9px; font-weight: 800; fill: #6d28d9; pointer-events: none; }
    .md-cpt.part .md-cdot { fill: #fef3c7; stroke: #f59e0b; }
    .md-cpt.ok .md-cdot { fill: #10b981; stroke: #10b981; }
    .md-cpt.ok .md-cnum { fill: #fff; }
    .md-cpt.ok .md-cline { stroke: #10b981; }
    .md-cpt.on .md-cdot { fill: #8b5cf6; stroke: #6d28d9; }
    .md-cpt.on .md-cnum { fill: #fff; }
    .md-cpt.on .md-cline { stroke: #6d28d9; stroke-width: 2.4; stroke-dasharray: none; stroke-opacity: 1; }

    .md-list { display: flex; flex-direction: column; gap: 6px; }
    .md-row { display: grid; grid-template-columns: 26px 130px minmax(0, 1fr); align-items: center; gap: 10px; padding: 6px 10px; border: 1px solid #ececf3; border-radius: 14px; transition: .12s; }
    @media (max-width: 520px) { .md-row { grid-template-columns: 26px minmax(0, 1fr); } .md-ins { grid-column: 1 / -1; } }
    .md-row.ok { border-color: #a7f3d0; background: #f0fdf7; }
    .md-row.on { border-color: #8b5cf6; background: #faf8ff; box-shadow: 0 0 0 3px rgba(139,92,246,.15); }
    .md-n { width: 24px; height: 24px; border-radius: 99px; display: grid; place-items: center; font-size: 11.5px; font-weight: 800; color: #6d28d9; border: 1.5px solid #8b5cf6; background: #fff; }
    .md-row.ok .md-n { background: #10b981; border-color: #10b981; color: #fff; }
    .md-row.on .md-n { background: #8b5cf6; color: #fff; }
    .md-name { font-size: 13.5px; font-weight: 700; color: #3b3b4f; }
    .md-ins { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 6px; }
    .md-ins.one { grid-template-columns: minmax(0, 1fr); max-width: 50%; }
    .md-ins label { display: flex; align-items: center; gap: 6px; background: #f7f7fb; border-radius: 10px; padding: 2px 10px; cursor: text; }
    .md-ins label:focus-within { background: #fff; box-shadow: inset 0 0 0 1.5px #8b5cf6; }
    .md-ins small { font-size: 11px; font-weight: 700; color: #9a9ab0; white-space: nowrap; }
    .md-ins input { font-size: 15px; }

    /* Quadro de cálculos */
    .mc-alert { margin-bottom: 14px; padding: 10px 14px; border-radius: 12px; background: #fffbeb; border: 1px solid #fde68a; color: #92400e; font-size: 13px; }
    .mc-alert a { font-weight: 800; color: #6d28d9; margin-left: 6px; }
    .mc-top { display: grid; grid-template-columns: minmax(0, 300px) minmax(0, 1fr); gap: 16px; }
    @media (max-width: 900px) { .mc-top { grid-template-columns: 1fr; } }
    .mc-tile { border: 1px solid #ececf3; border-radius: 16px; padding: 14px 16px; }
    .mc-ey { font-size: 11.5px; font-weight: 800; text-transform: uppercase; letter-spacing: .07em; color: #6b6b80; }
    .mc-big { font-size: 30px; font-weight: 800; line-height: 1.1; margin: 2px 0 6px; }
    .mc-big small { font-size: 13px; font-weight: 600; color: #6b6b80; }
    .mc-chip { display: inline-block; padding: 3px 10px; border-radius: 99px; font-size: 12px; font-weight: 800; background: #f1f1f6; color: #6b6b80; }
    .mc-chip.good { background: #dcfce7; color: #047857; }
    .mc-chip.mid { background: #e0f2fe; color: #0369a1; }
    .mc-chip.warn { background: #fef3c7; color: #92400e; }
    .mc-chip.bad { background: #ffe4e6; color: #be123c; }
    .mc-scale { margin: 14px 0 4px; }
    .mc-bar { position: relative; display: flex; height: 8px; border-radius: 99px; overflow: visible; }
    .mc-bar i { height: 8px; display: block; }
    .mc-bar i:first-child { border-radius: 99px 0 0 99px; } .mc-bar i:nth-child(5) { border-radius: 0 99px 99px 0; }
    .mc-bar i.good { background: #6ee7b7; } .mc-bar i.warn { background: #fcd34d; } .mc-bar i.bad1 { background: #fda4af; } .mc-bar i.bad2 { background: #fb7185; }
    .mc-bar b { position: absolute; top: -5px; width: 4px; height: 18px; margin-left: -2px; border-radius: 3px; background: #14141c; box-shadow: 0 0 0 2px #fff; transition: left .25s; }
    .mc-ticks { position: relative; height: 16px; font-size: 10.5px; color: #9a9ab0; }
    .mc-ticks span { position: absolute; transform: translateX(-50%); top: 3px; }
    .mc-imc-t { width: 100%; margin-top: 8px; font-size: 12.5px; border-collapse: collapse; }
    .mc-imc-t td { padding: 4px 6px; border-top: 1px solid #f1f1f6; color: #6b6b80; }
    .mc-imc-t td:last-child { text-align: right; }
    .mc-imc-t tr.on td { background: #f5f3ff; color: #6d28d9; font-weight: 800; }
    .mc-protos { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 12px; align-content: start; }
    @media (max-width: 640px) { .mc-protos { grid-template-columns: 1fr; } }
    .mc-proto { border: 1px solid #ececf3; border-radius: 16px; padding: 14px; min-height: 150px; }
    .mc-proto.ready { border-color: #ddd6fe; background: linear-gradient(180deg, #faf8ff, #fff); }
    .mc-ph b { font-size: 14.5px; font-weight: 800; }
    .mc-ph span { font-size: 12px; color: #9a9ab0; margin-left: 4px; }
    .mc-pct { margin: 8px 0 6px; font-size: 30px; font-weight: 800; line-height: 1; background: linear-gradient(135deg, #06b6d4, #8b5cf6); -webkit-background-clip: text; background-clip: text; color: transparent; }
    .mc-pct small { display: block; font-size: 12px; font-weight: 600; color: #6b6b80; -webkit-text-fill-color: #6b6b80; margin-top: 4px; }
    .mc-dl { margin: 10px 0 0; font-size: 12.5px; }
    .mc-dl > div { display: flex; justify-content: space-between; gap: 8px; padding: 4px 0; border-top: 1px solid #f1f1f6; }
    .mc-dl dt { color: #6b6b80; } .mc-dl dd { margin: 0; font-weight: 800; white-space: nowrap; }
    .mc-wait { margin-top: 10px; font-size: 12.5px; color: #9a9ab0; line-height: 1.5; }
    .mc-wait b { color: #6b6b80; }
    .mc-sumrow { grid-column: 1 / -1; display: flex; justify-content: space-between; align-items: center; padding: 10px 14px; border-radius: 14px; background: linear-gradient(135deg, rgba(34,211,238,.1), rgba(168,85,247,.12)); font-size: 13px; font-weight: 700; color: #3b3b4f; }
    .mc-sumrow b { font-size: 18px; color: #6d28d9; }
    .mc-class { margin-top: 16px; border-top: 1px solid #ececf3; padding-top: 14px; }
    .mc-ch b { font-size: 14.5px; font-weight: 800; display: block; }
    .mc-ch span { font-size: 12.5px; color: #6b6b80; }
    .mc-ch i { font-style: normal; font-weight: 800; color: #6d28d9; }
    .mc-scroll { overflow-x: auto; margin-top: 10px; }
    .mc-t { width: 100%; min-width: 680px; border-collapse: separate; border-spacing: 0; font-size: 12.5px; text-align: center; }
    .mc-t th, .mc-t td { padding: 7px 6px; border-bottom: 1px solid #f1f1f6; }
    .mc-t thead th { font-size: 11px; font-weight: 800; text-transform: uppercase; letter-spacing: .04em; color: #fff; }
    .mc-t thead th:first-child { color: #6b6b80; background: #f7f7fb; border-radius: 10px 0 0 0; }
    .mc-t thead th:last-child { border-radius: 0 10px 0 0; }
    .mc-t thead .c0 { background: #059669; } .mc-t thead .c1 { background: #10b981; } .mc-t thead .c2 { background: #34d399; }
    .mc-t thead .c3 { background: #38bdf8; } .mc-t thead .c4 { background: #f59e0b; } .mc-t thead .c5 { background: #f97316; } .mc-t thead .c6 { background: #e11d48; }
    .mc-t tbody th { font-weight: 700; color: #3b3b4f; text-align: left; white-space: nowrap; }
    .mc-t tbody td { color: #6b6b80; }
    .mc-t tbody tr.on th, .mc-t tbody tr.on td { background: #f5f3ff; color: #14141c; font-weight: 700; }
    .mc-tags { display: inline-flex; gap: 3px; margin-left: 4px; vertical-align: middle; }
    .mc-tags i { font-style: normal; font-size: 10px; font-weight: 800; color: #fff; background: #8b5cf6; border-radius: 6px; padding: 1px 5px; }
</style>
