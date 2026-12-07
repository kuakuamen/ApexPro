{{-- Botão "Salvar na biblioteca" + janela. Parâmetros: $action, $defaultName, $type ('treino'|'dieta'), $btnClass --}}
@php
    $cats = $type === 'dieta' ? \App\Support\Library\DietLibrary::CATEGORIES : \App\Support\Library\WorkoutLibrary::CATEGORIES;
    $label = $type === 'dieta' ? 'dieta' : 'treino';
@endphp
<div x-data="{ open: false }" style="display:inline-block;">
    <button type="button" class="{{ $btnClass }}" @click="open = true">
        <svg fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 5a2 2 0 012-2h10a2 2 0 012 2v16l-7-3.5L5 21V5z"/></svg>
        Salvar na biblioteca
    </button>

    <template x-teleport="body">
        <div x-show="open" x-cloak @keydown.escape.window="open = false"
             style="position:fixed;inset:0;z-index:200;background:rgba(11,11,18,.45);overflow-y:auto;">
          <div style="min-height:100%;display:flex;align-items:center;justify-content:center;padding:16px;">
            <form method="POST" action="{{ $action }}" @click.outside="open = false" class="apx-light"
                  style="background:#fff;border-radius:18px;width:100%;max-width:460px;padding:22px;box-shadow:0 30px 70px rgba(0,0,0,.25);display:flex;flex-direction:column;gap:14px;color:#0b0b12;">
                @csrf
                <div>
                    <div style="font-size:18px;font-weight:800;">Salvar {{ $label }} na Biblioteca</div>
                    <div style="font-size:13px;color:#6b6b80;margin-top:4px;line-height:1.45;">
                        Vira um modelo seu, para usar com outros alunos (pela Biblioteca ou pedindo ao assessor no WhatsApp). Só você vê os seus modelos.
                    </div>
                </div>
                <div>
                    <label class="apx-label">Nome do modelo</label>
                    <input name="name" class="apx-input" value="{{ $defaultName }}" maxlength="255" required>
                </div>
                <div>
                    <label class="apx-label">Categorias <span style="color:#8a8aa0;font-weight:400;">(opcional, ajuda a achar depois)</span></label>
                    <div style="display:flex;flex-wrap:wrap;gap:6px;">
                        @foreach($cats as $k => $c)
                            <label style="display:inline-flex;align-items:center;gap:6px;font-size:13px;font-weight:600;border:1px solid #e4e4ee;border-radius:999px;padding:5px 11px;cursor:pointer;">
                                <input type="checkbox" name="categories[]" value="{{ $k }}" style="accent-color:#7c3aed;"> {{ $c }}
                            </label>
                        @endforeach
                    </div>
                </div>
                <div>
                    <label class="apx-label">Observação <span style="color:#8a8aa0;font-weight:400;">(opcional)</span></label>
                    <textarea name="description" class="apx-input" rows="2" maxlength="1000" placeholder="Ex.: bom para quem volta de férias, 3x na semana"></textarea>
                </div>
                <div style="display:flex;gap:8px;justify-content:flex-end;">
                    <button type="button" class="apx-btn-soft" @click="open = false">Cancelar</button>
                    <button type="submit" class="apx-btn apx-btn-primary">Salvar modelo</button>
                </div>
            </form>
          </div>
        </div>
    </template>
</div>
