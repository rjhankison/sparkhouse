{{-- Installed (standalone) app only: iOS hides the browser's back button, so give the app its own. --}}
@auth
<nav class="sh-appnav" aria-label="App navigation">
    <button type="button" onclick="history.length > 1 ? history.back() : (location.href = '/swipe')" aria-label="Back">
        <x-filament::icon icon="heroicon-o-chevron-left" class="h-6 w-6" /><span>Back</span>
    </button>
    <a href="/swipe" wire:navigate class="{{ request()->is('swipe') ? 'on' : '' }}"><x-filament::icon icon="heroicon-o-hand-thumb-up" class="h-6 w-6" /><span>Swipe</span></a>
    <a href="/listings" wire:navigate class="{{ request()->is('listings*') ? 'on' : '' }}"><x-filament::icon icon="heroicon-o-sparkles" class="h-6 w-6" /><span>Matches</span></a>
    <a href="/rooms" wire:navigate class="{{ request()->is('rooms*') ? 'on' : '' }}"><x-filament::icon icon="heroicon-o-home-modern" class="h-6 w-6" /><span>Rooms</span></a>
    <a href="/" wire:navigate class="{{ request()->is('/') ? 'on' : '' }}"><x-filament::icon icon="heroicon-o-squares-2x2" class="h-6 w-6" /><span>Home</span></a>
</nav>
@endauth
<style>
    .sh-appnav { display: none; }
    @media (display-mode: standalone) {
        .sh-appnav { display: grid; grid-template-columns: repeat(5, 1fr); position: fixed; z-index: 40; left: 0; right: 0; bottom: 0;
            padding: .35rem .25rem calc(.35rem + env(safe-area-inset-bottom)); background: rgb(255 255 255 / .96); border-top: 1px solid rgb(120 113 108 / .2);
            backdrop-filter: blur(8px); }
        .dark .sh-appnav { background: rgb(28 25 23 / .96); }
        .sh-appnav a, .sh-appnav button { display: grid; justify-items: center; gap: .1rem; font-size: .68rem; font-weight: 600; color: rgb(120 113 108); padding: .2rem 0; }
        .sh-appnav .on { color: rgb(29 107 82); }
        .sh-appnav a { position: relative; transition: color .15s; }
        .sh-appnav a::before { content: ''; position: absolute; top: -.35rem; left: 30%; right: 30%; height: 3px; border-radius: 0 0 3px 3px; background: var(--sh-green, #1d6b52); transform: scaleX(0); transition: transform .25s cubic-bezier(.2, .7, .2, 1); }
        .sh-appnav a.on::before { transform: scaleX(1); }
        .sh-appnav a:active, .sh-appnav button:active { transform: scale(.92); }
        body { padding-bottom: calc(4.25rem + env(safe-area-inset-bottom)); }
    }
</style>

{{-- In-app viewer: image and PDF links open in an overlay with a close button instead of
     navigating to a bare file (the installed app has no browser back button). External links
     (Pinterest, Craigslist) open in Safari. --}}
<div id="sh-viewer" class="sh-viewer" hidden role="dialog" aria-modal="true" aria-label="Image viewer">
    <div class="sh-viewer-bar">
        <button type="button" id="sh-viewer-zoom" aria-label="Zoom">Zoom</button>
        <span id="sh-viewer-count" class="sh-viewer-count"></span>
        <button type="button" id="sh-viewer-close" aria-label="Close">✕ Close</button>
    </div>
    <div class="sh-viewer-body" id="sh-viewer-body"></div>
    <button type="button" id="sh-viewer-prev" class="sh-viewer-nav prev" aria-label="Previous photo" hidden>‹</button>
    <button type="button" id="sh-viewer-next" class="sh-viewer-nav next" aria-label="Next photo" hidden>›</button>
    <p id="sh-viewer-caption" class="sh-viewer-caption" hidden></p>
</div>
<script>
(() => {
    // With SPA navigation this script runs again on every page; listeners go on once, and the
    // viewer's elements are looked up fresh because the body is swapped.
    if (window.__shViewer) return;
    window.__shViewer = true;
    const $ = (id) => document.getElementById(id);
    const standalone = matchMedia('(display-mode: standalone)').matches || navigator.standalone;
    // A gallery is every link sharing a data-gallery name (hidden ones too, for extra photos).
    let set = [], at = 0;
    const close = () => { const v = $('sh-viewer'); if (!v) return; v.hidden = true; $('sh-viewer-body').innerHTML = ''; document.documentElement.style.overflow = ''; set = []; };
    const show = (i) => {
        at = (i + set.length) % set.length;
        const a = set[at];
        open(a.href, 'img');
        const many = set.length > 1;
        $('sh-viewer-prev').hidden = $('sh-viewer-next').hidden = !many;
        $('sh-viewer-count').textContent = many ? `${at + 1} / ${set.length}` : '';
        const cap = $('sh-viewer-caption'), text = a.dataset.caption || '', link = a.dataset.link;
        cap.innerHTML = '';
        if (text || link) {
            cap.append(text);
            if (link) { const l = document.createElement('a'); l.href = link; l.target = '_blank'; l.rel = 'noopener'; l.textContent = 'Open source'; cap.append(' ', l); }
        }
        cap.hidden = !(text || link);
    };
    const open = (url, kind) => {
        const v = $('sh-viewer'), body = $('sh-viewer-body');
        if (!v) { location.href = url; return; }
        body.innerHTML = '';
        if (kind === 'pdf') {
            const f = document.createElement('iframe'); f.src = url; f.title = 'Document'; body.appendChild(f);
        } else {
            const img = document.createElement('img'); img.src = url; img.alt = '';
            img.className = 'sh-loading-img';
            img.addEventListener('load', () => img.classList.remove('sh-loading-img'));
            img.addEventListener('dblclick', () => img.classList.toggle('zoom'));
            body.appendChild(img);
        }
        $('sh-viewer-zoom').hidden = kind === 'pdf';
        if (!set.length) { $('sh-viewer-prev').hidden = $('sh-viewer-next').hidden = $('sh-viewer-caption').hidden = true; $('sh-viewer-count').textContent = ''; }
        v.hidden = false; document.documentElement.style.overflow = 'hidden';
    };
    document.addEventListener('click', (e) => {
        if (e.target.closest('#sh-viewer-close')) { close(); return; }
        if (e.target.closest('#sh-viewer-zoom')) { $('sh-viewer-body')?.querySelector('img')?.classList.toggle('zoom'); return; }
        if (e.target.closest('#sh-viewer-prev')) { show(at - 1); return; }
        if (e.target.closest('#sh-viewer-next')) { show(at + 1); return; }
        if (e.target === $('sh-viewer') || e.target === $('sh-viewer-body')) { close(); return; }
        const a = e.target.closest('a[href]');
        if (!a || a.closest('#sh-viewer') || e.metaKey || e.ctrlKey) return;
        if (a.dataset.gallery) {
            e.preventDefault(); e.stopPropagation();
            set = [...document.querySelectorAll('a[data-gallery]')].filter((x) => x.dataset.gallery === a.dataset.gallery);
            show(Math.max(0, set.indexOf(a)));
            return;
        }
        const url = new URL(a.getAttribute('href'), location.href);
        const path = url.pathname.toLowerCase();
        const image = /\.(png|jpe?g|webp|gif|svg)$/.test(path) || url.hostname === 'images.craigslist.org';
        if (image) { e.preventDefault(); e.stopPropagation(); open(url.href, 'img'); return; }
        if (path.endsWith('.pdf') && url.origin === location.origin) { e.preventDefault(); e.stopPropagation(); open(url.href, 'pdf'); return; }
        if (standalone && url.origin !== location.origin && !a.target) a.target = '_blank';
    }, true);
    document.addEventListener('keydown', (e) => {
        if ($('sh-viewer')?.hidden !== false) return;
        if (e.key === 'Escape') close();
        if (set.length > 1 && e.key === 'ArrowLeft') show(at - 1);
        if (set.length > 1 && e.key === 'ArrowRight') show(at + 1);
    });
    // Swipe left or right through a gallery (not while zoomed in).
    let x0 = null;
    document.addEventListener('touchstart', (e) => { x0 = e.target.closest('#sh-viewer-body') && e.touches.length === 1 ? e.touches[0].clientX : null; }, { passive: true });
    document.addEventListener('touchend', (e) => {
        if (x0 === null || set.length < 2 || $('sh-viewer-body')?.querySelector('img.zoom')) return;
        const dx = e.changedTouches[0].clientX - x0; x0 = null;
        if (Math.abs(dx) > 50) show(at + (dx < 0 ? 1 : -1));
    }, { passive: true });
    document.addEventListener('livewire:navigate', close);
})();
</script>
<style>
    .sh-viewer { position: fixed; inset: 0; z-index: 60; background: rgb(12 10 9 / .94); display: grid; grid-template-rows: auto 1fr; padding-top: env(safe-area-inset-top); }
    .sh-viewer[hidden] { display: none; }
    .sh-viewer-bar { display: flex; justify-content: space-between; align-items: center; padding: .6rem .9rem; color: #fff; font-weight: 600; font-size: .95rem; }
    .sh-viewer-bar a { color: rgb(214 211 209); text-decoration: underline; font-weight: 500; }
    .sh-viewer-bar button { padding: .45rem .8rem; border-radius: 999px; background: rgb(255 255 255 / .15); color: #fff; }
    .sh-viewer-body { overflow: auto; display: grid; place-items: center; padding: .5rem .5rem calc(.5rem + env(safe-area-inset-bottom)); touch-action: pan-x pan-y pinch-zoom; -webkit-overflow-scrolling: touch; }
    .sh-viewer-body img { max-width: 100%; max-height: 100%; object-fit: contain; background: #fff; border-radius: .25rem; }
    .sh-viewer-body img.sh-loading-img { min-width: 60vw; min-height: 40vh; background: linear-gradient(100deg, #292524 30%, #57534e 50%, #292524 70%); background-size: 250% 100%; animation: sh-shimmer 1.3s ease-in-out infinite; }
    .sh-viewer-body img.zoom { max-width: none; max-height: none; width: 250%; }
    .sh-viewer-count { font-size: .85rem; opacity: .8; }
    .sh-viewer-nav { position: fixed; top: 50%; transform: translateY(-50%); width: 2.75rem; height: 2.75rem; border-radius: 999px; background: rgb(255 255 255 / .18); color: #fff; font-size: 1.8rem; line-height: 1; display: grid; place-items: center; }
    .sh-viewer-nav[hidden] { display: none; }
    .sh-viewer-nav.prev { left: .5rem; } .sh-viewer-nav.next { right: .5rem; }
    .sh-viewer-caption { position: fixed; left: 0; right: 0; bottom: 0; margin: 0; padding: .7rem 1rem calc(.7rem + env(safe-area-inset-bottom)); background: linear-gradient(transparent, rgb(0 0 0 / .8)); color: #fff; font-size: .9rem; line-height: 1.4; }
    .sh-viewer-caption[hidden] { display: none; }
    .sh-viewer-caption a { color: #fff; text-decoration: underline; }
    .sh-viewer-body iframe { width: 100%; height: 100%; border: 0; background: #fff; border-radius: .25rem; }
</style>
