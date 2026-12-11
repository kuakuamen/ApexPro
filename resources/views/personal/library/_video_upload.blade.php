{{-- Envio de vídeo do personal (usado em Meus vídeos e em "Substituir vídeo" no treino). --}}
@once
<script>
window.apxVideo = {
    max: {{ \App\Support\VideoProcessor::MAX_SECONDS }},
    storeUrl: @js(route('personal.videos.store')),
    // Lê a duração no próprio aparelho antes de enviar (evita esperar o envio de um vídeo longo).
    seconds(file) {
        return new Promise((resolve) => {
            const v = document.createElement('video');
            v.preload = 'metadata';
            v.muted = true;
            const url = URL.createObjectURL(file);
            const done = (s) => { URL.revokeObjectURL(url); resolve(s); };
            v.onloadedmetadata = () => done(isFinite(v.duration) ? v.duration : null);
            v.onerror = () => done(null);
            setTimeout(() => done(null), 8000);
            v.src = url;
        });
    },
    async upload({ file, name, group, replaceId }, onProgress) {
        if (!file) throw new Error('Escolha o vídeo.');
        if (file.size > 200 * 1024 * 1024) throw new Error('O vídeo passa de 200 MB. Grave em resolução menor ou corte o vídeo.');
        const s = await this.seconds(file);
        if (s && s > this.max + 1) throw new Error('O vídeo tem ' + Math.round(s) + ' segundos. O limite é ' + this.max + ' segundos: corte o vídeo no celular e envie de novo.');
        const fd = new FormData();
        fd.append('video', file);
        fd.append('name', name);
        if (group) fd.append('group', group);
        if (replaceId) fd.append('replace_id', replaceId);
        if (s) fd.append('seconds', s.toFixed(2));
        return new Promise((resolve, reject) => {
            const x = new XMLHttpRequest();
            x.open('POST', this.storeUrl);
            x.setRequestHeader('X-CSRF-TOKEN', document.querySelector('meta[name=csrf-token]').content);
            x.setRequestHeader('Accept', 'application/json');
            x.upload.onprogress = (e) => e.lengthComputable && onProgress && onProgress(Math.round(e.loaded / e.total * 100));
            x.upload.onload = () => onProgress && onProgress(100);
            x.onload = () => {
                let j = {};
                try { j = JSON.parse(x.responseText); } catch (e) {}
                if (x.status >= 200 && x.status < 300 && j.video) return resolve(j.video);
                if (x.status === 413) return reject(new Error('O vídeo é grande demais para enviar. Corte ou grave em resolução menor.'));
                const msg = j.errors ? Object.values(j.errors)[0][0] : (j.message || 'Não deu para enviar o vídeo agora. Tente de novo.');
                reject(new Error(msg));
            };
            x.onerror = () => reject(new Error('A internet caiu durante o envio. Tente de novo.'));
            x.send(fd);
        });
    },
};
</script>
@endonce
