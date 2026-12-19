{{--
    Campo "adicionar fotos" (aba Fotos do personal e Fotos da semana do aluno).
    Junta as fotos escolhidas (de 1 a $max), mostra miniaturas com ✕, reduz cada foto no navegador
    (até 1920px, JPG) para 10 fotos de celular subirem rápido, e põe tudo no <input name="$name[]">.
    Uso: <div x-data="apxPhotoPicker(10)"> ... @include('partials.photo-picker', ['name' => 'photos']) ... </div>
--}}
<div class="apx-pp">
    <input type="file" name="{{ $name }}[]" multiple class="apx-pp-real" x-ref="real" tabindex="-1" aria-hidden="true">
    <div class="apx-pp-grid">
        <template x-for="(f, i) in files" :key="f.id">
            <div class="apx-pp-th">
                <img :src="f.url" alt="">
                <span class="apx-pp-n" x-text="i + 1"></span>
                <button type="button" class="apx-pp-x" @click="remove(i)" aria-label="Tirar foto">✕</button>
            </div>
        </template>
        <label class="apx-pp-add" x-show="files.length < max">
            <input type="file" accept="image/*" multiple style="display:none;" @change="add($event.target.files); $event.target.value = ''">
            <span class="apx-pp-plus">+</span>
            <span x-text="files.length ? 'Adicionar mais' : 'Adicionar fotos'"></span>
        </label>
    </div>
    <div class="apx-pp-foot">
        <span x-text="files.length + ' de ' + max + ' fotos'"></span>
        <span x-show="busy" x-cloak>Preparando fotos…</span>
        <span x-show="warn" x-cloak class="apx-pp-warn" x-text="warn"></span>
    </div>
</div>
@once
<style>
    .apx-pp-real { position: absolute; width: 1px; height: 1px; opacity: 0; pointer-events: none; }
    .apx-pp-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(92px, 1fr)); gap: 8px; }
    .apx-pp-th, .apx-pp-add { position: relative; aspect-ratio: 3 / 4; border-radius: 14px; overflow: hidden; }
    .apx-pp-th { background: #f1f1f6; }
    .apx-pp-th img { width: 100%; height: 100%; object-fit: cover; display: block; }
    .apx-pp-n { position: absolute; left: 6px; bottom: 6px; min-width: 20px; height: 20px; padding: 0 6px; border-radius: 99px; background: rgba(11,11,18,.7); color: #fff; font-size: 11px; font-weight: 800; display: grid; place-items: center; }
    .apx-pp-x { position: absolute; top: 6px; right: 6px; width: 24px; height: 24px; border-radius: 50%; background: rgba(11,11,18,.65); color: #fff; font-size: 12px; display: grid; place-items: center; border: 0; cursor: pointer; }
    .apx-pp-add { display: flex; flex-direction: column; align-items: center; justify-content: center; gap: 4px; border: 2px dashed #ddd6fe; background: #faf8ff; color: #6d28d9; font-size: 12.5px; font-weight: 700; cursor: pointer; text-align: center; padding: 6px; }
    .apx-pp-add:hover { border-color: #a78bfa; }
    .apx-pp-plus { font-size: 28px; line-height: 1; font-weight: 400; }
    .apx-pp-foot { display: flex; gap: 12px; flex-wrap: wrap; margin-top: 8px; font-size: 12.5px; font-weight: 700; color: #6b6b80; }
    .apx-pp-warn { color: #be123c; }
</style>
<script>
    window.apxShrinkImage = window.apxShrinkImage || function (file, maxSide = 1920, quality = 0.85) {
        return new Promise((resolve) => {
            if (!/^image\/(jpeg|png|webp)$/i.test(file.type) || file.size < 400 * 1024) return resolve(file);
            const img = new Image(), url = URL.createObjectURL(file);
            img.onload = () => {
                const r = Math.min(1, maxSide / Math.max(img.width, img.height));
                const c = document.createElement('canvas');
                c.width = Math.round(img.width * r); c.height = Math.round(img.height * r);
                c.getContext('2d').drawImage(img, 0, 0, c.width, c.height);
                URL.revokeObjectURL(url);
                c.toBlob(b => resolve(b && b.size < file.size ? new File([b], file.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' }) : file), 'image/jpeg', quality);
            };
            img.onerror = () => { URL.revokeObjectURL(url); resolve(file); };
            img.src = url;
        });
    };
    window.apxPhotoPicker = window.apxPhotoPicker || function (max) {
        let seq = 0;
        return {
            max, files: [], busy: 0, warn: '',
            async add(list) {
                this.warn = '';
                const picked = [...list];
                const room = this.max - this.files.length;
                if (picked.length > room) this.warn = 'Ficaram só ' + this.max + ' fotos (o máximo por envio).';
                this.busy++;
                try {
                    for (const f of picked.slice(0, Math.max(0, room))) {
                        const small = await window.apxShrinkImage(f);
                        this.files.push({ id: ++seq, file: small, url: URL.createObjectURL(small) });
                    }
                } finally { this.busy--; this.sync(); }
            },
            remove(i) { URL.revokeObjectURL(this.files[i].url); this.files.splice(i, 1); this.warn = ''; this.sync(); },
            sync() {
                if (typeof DataTransfer === 'undefined') return;
                const dt = new DataTransfer();
                this.files.forEach(f => dt.items.add(f.file));
                this.$refs.real.files = dt.files;
            },
            canSend() { return this.files.length > 0 && !this.busy; },
        };
    };
</script>
@endonce
