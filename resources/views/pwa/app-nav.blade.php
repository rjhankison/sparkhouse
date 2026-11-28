{{-- Installed (standalone) app only: iOS hides the browser's back button, so give the app its own. --}}
@auth
<nav class="sh-appnav" aria-label="App navigation">
    <button type="button" onclick="history.length > 1 ? history.back() : (location.href = '/swipe')" aria-label="Back">
        <x-filament::icon icon="heroicon-o-chevron-left" class="h-6 w-6" /><span>Back</span>
    </button>
    <a href="/swipe" class="{{ request()->is('swipe') ? 'on' : '' }}"><x-filament::icon icon="heroicon-o-hand-thumb-up" class="h-6 w-6" /><span>Swipe</span></a>
    <a href="/listings" class="{{ request()->is('listings*') ? 'on' : '' }}"><x-filament::icon icon="heroicon-o-sparkles" class="h-6 w-6" /><span>Matches</span></a>
    <a href="/rooms" class="{{ request()->is('rooms*') ? 'on' : '' }}"><x-filament::icon icon="heroicon-o-home-modern" class="h-6 w-6" /><span>Rooms</span></a>
    <a href="/" class="{{ request()->is('/') ? 'on' : '' }}"><x-filament::icon icon="heroicon-o-squares-2x2" class="h-6 w-6" /><span>Home</span></a>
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
        body { padding-bottom: calc(4.25rem + env(safe-area-inset-bottom)); }
    }
</style>

{{-- In-app viewer: image and PDF links open in an overlay with a close button instead of
     navigating to a bare file (the installed app has no browser back button). External links
     (Pinterest, Craigslist) open in Safari. --}}
<div id="sh-viewer" class="sh-viewer" hidden role="dialog" aria-modal="true" aria-label="Image viewer">
    <div class="sh-viewer-bar">
        <button type="button" id="sh-viewer-zoom" aria-label="Zoom">Zoom</button>
        <button type="button" id="sh-viewer-close" aria-label="Close">✕ Close</button>
    </div>
    <div class="sh-viewer-body" id="sh-viewer-body"></div>
</div>
<script>
(() => {
    const v = document.getElementById('sh-viewer'), body = document.getElementById('sh-viewer-body');
    const standalone = matchMedia('(display-mode: standalone)').matches || navigator.standalone;
    const close = () => { v.hidden = true; body.innerHTML = ''; document.documentElement.style.overflow = ''; };
    const open = (url, kind) => {
        body.innerHTML = '';
        if (kind === 'pdf') {
            const f = document.createElement('iframe'); f.src = url; f.title = 'Document'; body.appendChild(f);
        } else {
            const img = document.createElement('img'); img.src = url; img.alt = '';
            img.addEventListener('dblclick', () => img.classList.toggle('zoom'));
            body.appendChild(img);
        }
        document.getElementById('sh-viewer-zoom').hidden = kind === 'pdf';
        v.hidden = false; document.documentElement.style.overflow = 'hidden';
    };
    document.getElementById('sh-viewer-close').addEventListener('click', close);
    document.getElementById('sh-viewer-zoom').addEventListener('click', () => body.querySelector('img')?.classList.toggle('zoom'));
    v.addEventListener('click', (e) => { if (e.target === v || e.target === body) close(); });
    document.addEventListener('keydown', (e) => { if (e.key === 'Escape' && !v.hidden) close(); });
    document.addEventListener('click', (e) => {
        const a = e.target.closest('a[href]');
        if (!a || a.closest('#sh-viewer') || e.metaKey || e.ctrlKey) return;
        const url = new URL(a.getAttribute('href'), location.href);
        const path = url.pathname.toLowerCase();
        const image = /\.(png|jpe?g|webp|gif|svg)$/.test(path) || url.hostname === 'images.craigslist.org';
        if (image) { e.preventDefault(); open(url.href, 'img'); return; }
        if (path.endsWith('.pdf') && url.origin === location.origin) { e.preventDefault(); open(url.href, 'pdf'); return; }
        if (standalone && url.origin !== location.origin && !a.target) a.target = '_blank';
    }, true);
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
    .sh-viewer-body img.zoom { max-width: none; max-height: none; width: 250%; }
    .sh-viewer-body iframe { width: 100%; height: 100%; border: 0; background: #fff; border-radius: .25rem; }
</style>
