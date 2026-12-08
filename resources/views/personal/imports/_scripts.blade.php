<div class="imp-load" data-loading hidden>
    <div class="imp-spin"></div>
    <b>Lendo seus arquivos…</b>
    <span>Isso pode levar até 1 minuto. Não feche esta página.</span>
</div>
<script>
(() => {
    document.querySelectorAll('[data-drop]').forEach(drop => {
        const input = drop.querySelector('[data-file]');
        const list = drop.parentElement.querySelector('[data-list]');
        const max = parseInt(drop.dataset.max || '0', 10);
        const maxBytes = parseInt(drop.dataset.maxBytes || '0', 10);
        const fileBytes = parseInt(drop.dataset.fileBytes || '0', 10);
        const bad = (text) => {
            const s = document.createElement('span');
            s.className = 'imp-file';
            s.style.cssText = 'background:#fff1f2;color:#9f1239;border-color:#fecdd3';
            s.textContent = text;
            list.appendChild(s);
        };
        drop.problem = () => {
            const total = [...input.files].reduce((t, f) => t + f.size, 0);
            if (max && input.files.length > max) return 'Máximo de ' + max + ' arquivos por vez.';
            const big = [...input.files].find(f => fileBytes && f.size > fileBytes);
            if (big) return 'O arquivo "' + big.name + '" passa de ' + drop.dataset.fileMb + ' MB. Use um arquivo menor ou um print da tela.';
            if (maxBytes && total > maxBytes) return 'Os arquivos passam de ' + drop.dataset.maxMb + ' MB juntos. Envie menos fotos por vez ou fotos menores (um print da tela costuma ser bem leve).';
            return null;
        };
        const show = () => {
            list.innerHTML = '';
            [...input.files].forEach(f => {
                const s = document.createElement('span');
                s.className = 'imp-file';
                s.textContent = '📄 ' + f.name;
                list.appendChild(s);
            });
            const p = drop.problem();
            if (p) bad(p);
        };
        input.addEventListener('change', show);
        ['dragenter', 'dragover'].forEach(e => drop.addEventListener(e, ev => { ev.preventDefault(); drop.classList.add('is-over'); }));
        ['dragleave', 'drop'].forEach(e => drop.addEventListener(e, ev => { ev.preventDefault(); drop.classList.remove('is-over'); }));
        drop.addEventListener('drop', ev => { if (ev.dataTransfer.files.length) { input.files = ev.dataTransfer.files; show(); } });
    });
    document.querySelectorAll('form[data-imp-form]').forEach(form => form.addEventListener('submit', (ev) => {
        const drop = form.querySelector('[data-drop]');
        const p = drop && drop.problem ? drop.problem() : null;
        if (p) { ev.preventDefault(); alert(p); return; }
        const btn = form.querySelector('button[type=submit]');
        if (btn) btn.disabled = true;
        // Planilha é instantânea; PDF/foto passa pela leitura automática e demora.
        const files = [...form.querySelectorAll('[data-file]')].flatMap(i => [...i.files]);
        if (files.some(f => !/\.(xlsx?|csv|txt)$/i.test(f.name))) {
            document.querySelector('[data-loading]').hidden = false;
        }
    }));
})();
</script>
