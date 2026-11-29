    // Remember her name between finds.
    let saved = ''; try { saved = localStorage.getItem('find-name') || ''; } catch (_) {}
    document.querySelectorAll('[data-name]').forEach((i) => { if (saved && !i.value) i.value = saved; });

    // Phone photos are big: shrink them to 2000px JPEGs before sending, so uploads are quick and small.
    const shrink = (file) => new Promise((resolve) => {
        if (!file.type.startsWith('image/')) return resolve(file);
        const url = URL.createObjectURL(file), im = new Image();
        im.onload = () => {
            const k = Math.min(1, 2000 / Math.max(im.naturalWidth, im.naturalHeight));
            const c = document.createElement('canvas'); c.width = Math.round(im.naturalWidth * k); c.height = Math.round(im.naturalHeight * k);
            c.getContext('2d').drawImage(im, 0, 0, c.width, c.height); URL.revokeObjectURL(url);
            c.toBlob((b) => resolve(b ? new File([b], (file.name || 'photo').replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' }) : file), 'image/jpeg', .85);
        };
        im.onerror = () => { URL.revokeObjectURL(url); resolve(file); };
        im.src = url;
    });
    document.querySelectorAll('[data-photos]').forEach((input) => input.addEventListener('change', () => {
        const box = input.closest('form').querySelector('[data-previews]'); box.innerHTML = '';
        [...input.files].slice(0, 3).forEach((f) => { const i = document.createElement('img'); i.src = URL.createObjectURL(f); i.alt = ''; box.appendChild(i); });
    }));
    document.querySelectorAll('form[data-find]').forEach((form) => form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const err = form.querySelector('[data-err]'), btn = form.querySelector('button[type=submit]');
        const files = [...form.querySelector('[data-photos]').files];
        err.hidden = true;
        if (!form.url.value.trim() && !files.length) { err.textContent = 'Add a link or at least one photo.'; err.hidden = false; return; }
        if (files.length > 3) { err.textContent = 'Up to 3 photos, please.'; err.hidden = false; return; }
        btn.disabled = true; btn.textContent = 'Sending…';
        const fd = new FormData(form); fd.delete('photos[]');
        for (const f of files) fd.append('photos[]', await shrink(f));
        try { localStorage.setItem('find-name', form.from_name.value.trim()); } catch (_) {}
        try {
            const res = await fetch(form.action, { method: 'POST', body: fd, headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content } });
            if (res.ok) { form.innerHTML = '<p class="ok">Sent. Thank you! Rich just got a notification.</p>'; return; }
            const j = await res.json().catch(() => ({}));
            err.textContent = res.status === 429 ? 'That\'s a lot of finds at once. Please try again in a bit.'
                : (j.errors ? Object.values(j.errors).flat()[0] : 'Something went wrong. Please try again.');
        } catch (_) { err.textContent = 'No connection. Please try again.'; }
        err.hidden = false; btn.disabled = false; btn.textContent = 'Send to Rich';
    }));
