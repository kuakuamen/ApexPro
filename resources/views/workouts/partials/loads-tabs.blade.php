{{-- Abas do treino: Treino | Cargas (precisa de um x-data com "tab" em volta) --}}
<style>
    .ld-tabs { display: inline-flex; width: max-content; max-width: 100%; gap: 4px; margin: 4px 0 16px; padding: 4px; border-radius: 14px; background: #fff; border: 1px solid #e8e8f0; box-shadow: 0 2px 8px rgba(15,23,42,.04); }
    .ld-tabs button { display: inline-flex; align-items: center; gap: 7px; padding: 9px 18px; border: 0; border-radius: 10px; background: none; font: inherit; font-size: 14px; font-weight: 700; color: #64748b; cursor: pointer; }
    .ld-tabs button svg { width: 17px; height: 17px; }
    @media (max-width: 760px) { .ld-tabs { display: flex; width: auto; } .ld-tabs button { flex: 1; justify-content: center; } }
    .ld-tabs button.on { background: linear-gradient(135deg, #7c3aed, #8b5cf6); color: #fff; box-shadow: 0 6px 14px rgba(124,58,237,.25); }
</style>
<div class="ld-tabs" role="tablist">
    <button type="button" role="tab" :class="tab === 'treino' && 'on'" :aria-selected="tab === 'treino'" @click="tab = 'treino'">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h10"/></svg>Treino
    </button>
    <button type="button" role="tab" :class="tab === 'cargas' && 'on'" :aria-selected="tab === 'cargas'" @click="tab = 'cargas'">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 17l6-6 4 4 8-8M15 7h6v6"/></svg>Cargas
    </button>
</div>
