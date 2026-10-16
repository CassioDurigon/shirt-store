import 'bootstrap';
document.querySelectorAll('[data-gallery]').forEach(button => button.addEventListener('click', () => {
    const photo = document.getElementById('main-photo');
    const video = document.getElementById('main-video');
    video.pause();
    video.removeAttribute('src');
    video.load();
    const isVideo = button.dataset.video === '1';
    photo.hidden = isVideo;
    video.hidden = !isVideo;
    if (isVideo) video.src = button.dataset.gallery;
    else photo.src = button.dataset.gallery;
}));
document.querySelectorAll('[data-mask]').forEach(input=>input.addEventListener('input',()=>{let v=input.value.replace(/\D/g,'');if(input.dataset.mask==='cpf'){v=v.slice(0,11).replace(/^(\d{3})(\d)/,'$1.$2').replace(/^(\d{3})\.(\d{3})(\d)/,'$1.$2.$3').replace(/(\d{3})(\d{1,2})$/,'$1-$2');}if(input.dataset.mask==='cep')v=v.slice(0,8).replace(/^(\d{5})(\d)/,'$1-$2');if(input.dataset.mask==='phone')v=v.slice(0,11).replace(/^(\d{2})(\d)/,'($1) $2').replace(/(\d{5})(\d{1,4})$/,'$1-$2');input.value=v;}));
document.querySelectorAll('img[data-fallback]').forEach(img=>{
    const fallback=()=>{if(img.src!==img.dataset.fallback)img.src=img.dataset.fallback;};
    img.addEventListener('error',fallback);
    if(img.complete && img.naturalWidth===0)fallback();
});
document.querySelectorAll('form[data-once]').forEach(form=>form.addEventListener('submit',()=>{if(form.checkValidity()){const b=form.querySelector('[type="submit"]');if(b){b.disabled=true;b.textContent='Processando…';}}}));
window.addEventListener('pageshow',()=>document.querySelectorAll('form[data-once] [type="submit"]').forEach(button=>{
    if(button.dataset.originalLabel)button.textContent=button.dataset.originalLabel;
    else button.dataset.originalLabel=button.textContent;
    button.disabled=false;
}));
document.querySelectorAll('[data-image-editor]').forEach(editor => {
    const input = editor.querySelector('textarea');
    const list = editor.querySelector('[data-image-list]');
    const previews = JSON.parse(editor.dataset.previews);
    const panel = editor.querySelector('[data-media-add]');
    const link = editor.querySelector('[data-media-url]');
    const error = editor.querySelector('[data-media-error]');
    const isVideo = url => { try { return /\.(mp4|webm|ogv)$/i.test(new URL(url).pathname); } catch { return false; } };
    let urls = [...new Set(input.value.split(/\r?\n/).map(url => url.trim()).filter(Boolean))];
    const move = (from, to) => {
        if (from === to || to < 0 || to >= urls.length) return;
        urls.splice(to, 0, urls.splice(from, 1)[0]);
        render();
        list.children[to].focus();
    };
    const render = () => {
        input.value = urls.join('\n');
        list.replaceChildren();
        const cover = urls.findIndex(url => !isVideo(url));
        urls.forEach((url, index) => {
            const card = document.createElement('div');
            card.className = 'media-sort-card';
            card.tabIndex = 0;
            card.dataset.index = index;
            card.setAttribute('aria-label', `Mídia ${index + 1}. Arraste ou use Alt e as setas para mover.`);
            if (isVideo(url)) {
                const icon = document.createElement('span');
                icon.className = 'media-preview d-flex align-items-center justify-content-center';
                icon.innerHTML = '<i class="bi bi-play-circle fs-1" aria-hidden="true"></i>';
                card.append(icon);
            } else {
                const image = document.createElement('img');
                image.className = 'media-preview';
                image.src = previews[url] || url;
                image.alt = `Foto ${index + 1}`;
                image.draggable = false;
                image.loading = 'lazy';
                card.append(image);
            }
            const label = document.createElement('span');
            label.className = 'small';
            label.textContent = index === cover ? 'Capa' : (isVideo(url) ? 'Vídeo' : `Foto ${index + 1}`);
            card.append(label);
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'media-remove';
            remove.textContent = '×';
            remove.setAttribute('aria-label', `Remover mídia ${index + 1}`);
            remove.addEventListener('click', () => { urls.splice(index, 1); render(); });
            card.append(remove);
            card.addEventListener('keydown', event => {
                if (event.altKey && ['ArrowLeft', 'ArrowRight'].includes(event.key)) {
                    event.preventDefault();
                    move(index, index + (event.key === 'ArrowLeft' ? -1 : 1));
                }
            });
            let start = null;
            let target = index;
            card.addEventListener('pointerdown', event => {
                if (event.target.closest('button') || event.button !== 0) return;
                start = {x: event.clientX, y: event.clientY};
                card.setPointerCapture(event.pointerId);
            });
            card.addEventListener('pointermove', event => {
                if (!start || Math.hypot(event.clientX-start.x, event.clientY-start.y) < 6) return;
                card.classList.add('is-dragging');
                list.querySelectorAll('.is-drop-target').forEach(el => el.classList.remove('is-drop-target'));
                const over = document.elementFromPoint(event.clientX, event.clientY)?.closest('[data-index]');
                if (over && list.contains(over)) { target = Number(over.dataset.index); over.classList.add('is-drop-target'); }
            });
            card.addEventListener('pointerup', () => {
                if (!start) return;
                start = null;
                card.classList.remove('is-dragging');
                list.querySelectorAll('.is-drop-target').forEach(el => el.classList.remove('is-drop-target'));
                move(index, target);
            });
            card.addEventListener('pointercancel', () => { start = null; target = index; render(); });
            list.append(card);
        });
        const add = document.createElement('button');
        add.type = 'button';
        add.className = 'media-add';
        add.textContent = '+';
        add.setAttribute('aria-label', 'Adicionar foto ou vídeo por link');
        add.addEventListener('click', () => { panel.hidden = false; link.focus(); });
        list.append(add);
    };
    const addLink = () => {
        error.textContent = '';
        const url = link.value.trim();
        try {
            const parsed = new URL(url);
            if (parsed.protocol !== 'https:' || parsed.username || parsed.password || url.length > 2048) throw new Error();
        } catch { error.textContent = 'Informe um link HTTPS válido e direto para o arquivo.'; return; }
        if (urls.includes(url)) { error.textContent = 'Este link já está na galeria.'; return; }
        if ([...urls, url].join('\n').length > 20000) { error.textContent = 'A galeria atingiu o limite de links.'; return; }
        urls.push(url);
        link.value = '';
        panel.hidden = true;
        render();
    };
    editor.querySelector('[data-media-confirm]').addEventListener('click', addLink);
    link.addEventListener('keydown', event => { if (event.key === 'Enter') { event.preventDefault(); addLink(); } });
    editor.querySelector('[data-media-cancel]').addEventListener('click', () => { panel.hidden = true; link.value = ''; error.textContent = ''; });
    render();
});
