{{-- Aba "Exames e laudos" do aluno: exames, laudos, indicações médicas e atestados. Espera $student. --}}
@php
    $docs = \App\Models\StudentDocument::where('student_id', $student->id)->where('personal_id', auth()->id())
        ->orderByDesc(\Illuminate\Support\Facades\DB::raw('COALESCE(document_date, DATE(created_at))'))->orderByDesc('id')->get();
    $docFields = ['doc_file', 'doc_kind', 'doc_title', 'doc_date', 'doc_notes'];
    $docOpen = $errors->hasAny($docFields);
    $kindIcon = ['exame' => '🧪', 'laudo' => '🩺', 'indicacao' => '📋', 'atestado' => '📄', 'outro' => '📎'];
@endphp
<style>
    .dc { color: #14141c; display: flex; flex-direction: column; gap: 16px; }
    .dc-card { background: #fff; border: 1px solid #ececf3; border-radius: 20px; padding: 20px 22px; box-shadow: 0 1px 2px rgba(20,20,40,.04), 0 10px 30px -18px rgba(20,20,40,.18); }
    .dc-top { display: flex; align-items: center; justify-content: space-between; gap: 12px; flex-wrap: wrap; }
    .dc-top h3 { font-size: 17px; font-weight: 800; }
    .dc-top p { font-size: 13px; color: #6b6b80; margin-top: 2px; }
    .dc-btn { display: inline-flex; align-items: center; gap: 7px; padding: 10px 16px; border-radius: 12px; font-size: 14px; font-weight: 700; border: 1px solid #ececf3; color: #3b3b4f; background: #fff; white-space: nowrap; }
    .dc-btn.pri { border: 0; color: #fff; background: linear-gradient(135deg, #22d3ee, #a855f7); box-shadow: 0 8px 20px -10px rgba(139,92,246,.6); }
    .dc-form { margin-top: 16px; display: grid; grid-template-columns: 1fr 1fr; gap: 12px; padding-top: 16px; border-top: 1px solid #f1f1f6; }
    .dc-form label { display: block; font-size: 12.5px; font-weight: 700; color: #4b4b63; margin-bottom: 5px; }
    .dc-form .full { grid-column: 1 / -1; }
    .dc-drop { display: flex; align-items: center; gap: 12px; padding: 16px; border: 2px dashed #ddd6fe; border-radius: 14px; background: #faf8ff; cursor: pointer; }
    .dc-drop:hover { border-color: #a78bfa; }
    .dc-drop b { font-size: 14px; } .dc-drop small { display: block; font-size: 12px; color: #6b6b80; }
    .dc-err { font-size: 12.5px; color: #be123c; margin-top: 4px; display: block; }
    .dc-list { display: grid; grid-template-columns: repeat(auto-fill, minmax(260px, 1fr)); gap: 12px; margin-top: 14px; }
    .dc-item { display: flex; gap: 12px; padding: 14px; border: 1px solid #ececf3; border-radius: 16px; background: #fff; transition: border-color .15s, box-shadow .15s; }
    .dc-item:hover { border-color: #c4b5fd; box-shadow: 0 10px 24px -16px rgba(109, 40, 217, .45); }
    .dc-thumb { width: 54px; height: 64px; flex-shrink: 0; border-radius: 10px; overflow: hidden; display: grid; place-items: center; font-size: 24px; background: #f5f3ff; }
    .dc-thumb img { width: 100%; height: 100%; object-fit: cover; }
    .dc-info { flex: 1; min-width: 0; }
    .dc-info b { display: block; font-size: 14.5px; font-weight: 800; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .dc-kind { display: inline-block; margin-top: 3px; font-size: 11px; font-weight: 800; padding: 2px 8px; border-radius: 99px; background: #f5f3ff; color: #6d28d9; }
    .dc-info small { display: block; font-size: 12px; color: #77728a; margin-top: 4px; }
    .dc-note { font-size: 12.5px; color: #3b3b4f; margin-top: 6px; line-height: 1.45; display: -webkit-box; -webkit-line-clamp: 3; -webkit-box-orient: vertical; overflow: hidden; }
    .dc-acts { display: flex; gap: 6px; margin-top: 8px; }
    .dc-acts a, .dc-acts button { font-size: 12.5px; font-weight: 800; padding: 6px 10px; border-radius: 9px; }
    .dc-acts a { color: #6d28d9; background: #f5f3ff; }
    .dc-acts button { color: #be123c; }
    .dc-acts button:hover { background: #fff1f2; }
    .dc-empty { text-align: center; padding: 34px 10px; color: #6b6b80; font-size: 14px; }
    .dc-empty div { font-size: 34px; margin-bottom: 6px; }
    .dc-lock { font-size: 12px; color: #77728a; display: flex; align-items: center; gap: 6px; margin-top: 12px; }
    @media (max-width: 700px) { .dc-form { grid-template-columns: 1fr; } }
</style>
<div class="dc" x-data="{ open: @js($docOpen), fileName: '' }">
    <div class="dc-card">
        <div class="dc-top">
            <div>
                <h3>Exames e laudos</h3>
                <p>Exames, laudos médicos, indicações e atestados do aluno, num lugar só para consultar antes de montar o treino.</p>
            </div>
            <button type="button" class="dc-btn pri" @click="open = !open" x-text="open ? 'Fechar' : '+ Adicionar documento'"></button>
        </div>

        <form x-show="open" x-cloak method="POST" action="{{ route('personal.students.documents.store', $student) }}" enctype="multipart/form-data" class="dc-form">
            @csrf
            <div class="full">
                <label class="dc-drop">
                    <span style="font-size:26px;">📎</span>
                    <span><b x-text="fileName || 'Escolher arquivo (PDF ou foto)'"></b><small>Até 20 MB. Pode tirar foto do laudo pelo celular.</small></span>
                    <input type="file" name="doc_file" accept="application/pdf,image/*" class="hidden" required @change="fileName = $event.target.files[0]?.name || ''">
                </label>
                @error('doc_file') <span class="dc-err">{{ $message }}</span> @enderror
            </div>
            <div>
                <label for="doc_kind">Tipo</label>
                <select id="doc_kind" name="doc_kind" class="apx-input">
                    @foreach(\App\Models\StudentDocument::KINDS as $k => $label)
                        <option value="{{ $k }}" @selected(old('doc_kind', 'exame') === $k)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="doc_date">Data do documento</label>
                <input id="doc_date" type="date" name="doc_date" class="apx-input" value="{{ old('doc_date') }}" max="{{ now()->toDateString() }}">
                @error('doc_date') <span class="dc-err">{{ $message }}</span> @enderror
            </div>
            <div class="full">
                <label for="doc_title">Nome</label>
                <input id="doc_title" type="text" name="doc_title" class="apx-input" maxlength="150" required value="{{ old('doc_title') }}" placeholder="Ex.: Hemograma completo, Laudo do ortopedista, Liberação do cardiologista">
                @error('doc_title') <span class="dc-err">{{ $message }}</span> @enderror
            </div>
            <div class="full">
                <label for="doc_notes">O que o médico disse (opcional)</label>
                <textarea id="doc_notes" name="doc_notes" class="apx-input" rows="3" maxlength="2000" placeholder="Ex.: condromalácia no joelho direito, evitar agachamento profundo e impacto por 60 dias">{{ old('doc_notes') }}</textarea>
            </div>
            <div class="full" style="display:flex;justify-content:flex-end;">
                <button type="submit" class="dc-btn pri">Guardar documento</button>
            </div>
        </form>

        @if($docs->isEmpty())
            <div class="dc-empty" x-show="!open">
                <div>🩺</div>
                Nenhum exame ou laudo guardado ainda.<br>Quando o aluno trouxer um, tire uma foto ou envie o PDF aqui.
            </div>
        @else
            <div class="dc-list">
                @foreach($docs as $d)
                    @php $url = route('personal.students.documents.show', [$student, $d->id]); @endphp
                    <div class="dc-item">
                        <a href="{{ $url }}" target="_blank" rel="noopener" class="dc-thumb">
                            @if($d->isImage() && ! str_contains((string) $d->mime, 'heic') && ! str_contains((string) $d->mime, 'heif'))
                                <img src="{{ $url }}" alt="" loading="lazy">
                            @else
                                {{ $kindIcon[$d->kind] ?? '📎' }}
                            @endif
                        </a>
                        <div class="dc-info">
                            <b title="{{ $d->title }}">{{ $d->title }}</b>
                            <span class="dc-kind">{{ $d->kindLabel() }}</span>
                            <small>{{ $d->document_date ? $d->document_date->format('d/m/Y') : 'Enviado ' . $d->created_at->format('d/m/Y') }} · {{ $d->sizeLabel() }}</small>
                            @if($d->notes)<p class="dc-note">{{ $d->notes }}</p>@endif
                            <div class="dc-acts">
                                <a href="{{ $url }}" target="_blank" rel="noopener">Abrir</a>
                                <form method="POST" action="{{ route('personal.students.documents.destroy', [$student, $d->id]) }}" onsubmit="return confirm('Apagar este documento? Não dá para desfazer.')">
                                    @csrf @method('DELETE')
                                    <button type="submit">Apagar</button>
                                </form>
                            </div>
                        </div>
                    </div>
                @endforeach
            </div>
        @endif
        <p class="dc-lock">🔒 Só você vê estes documentos. Eles ficam guardados de forma privada, sem link público.</p>
    </div>
</div>
