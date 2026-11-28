{{-- Loading feel for moving between sections. Lives in <head> so it runs once, even with
     wire:navigate swapping the page body. Pieces:
     - a slim warm-industrial progress bar (Livewire's navigate bar, restyled);
     - after a short pause, the page content fades and a shimmering skeleton takes its place;
     - the new page eases in.
     Respects "reduce motion". --}}
<style>
    :root { --sh-green: #1d6b52; --sh-ochre: #c8963e; --sh-cognac: #a4552c; }
    @view-transition { navigation: auto; }

    /* Progress bar */
    #nprogress { pointer-events: none; }
    #nprogress .bar { background: linear-gradient(90deg, var(--sh-green), var(--sh-ochre), var(--sh-cognac)) !important;
        height: 3px !important; top: env(safe-area-inset-top) !important; z-index: 1100 !important; border-radius: 0 3px 3px 0; }
    #nprogress .peg { box-shadow: 0 0 12px var(--sh-ochre), 0 0 6px var(--sh-ochre) !important; }
    #nprogress .spinner { display: none !important; }

    /* Page eases in */
    @keyframes sh-enter { from { opacity: 0; transform: translateY(8px); } to { opacity: 1; transform: none; } }
    .fi-main > * { animation: sh-enter .32s cubic-bezier(.2, .7, .2, 1) both; }

    /* While the next page loads */
    .fi-main { position: relative; }
    html.sh-nav .fi-main > :not(.sh-skel) { opacity: .25; filter: blur(1.5px) saturate(.6); transition: opacity .2s, filter .2s; pointer-events: none; }
    .sh-skel { position: absolute; inset: 0; z-index: 5; padding: inherit; display: grid; align-content: start; gap: 1rem;
        animation: sh-enter .2s ease-out both; pointer-events: none; background: var(--gray-50, #fafaf9); }
    .dark .sh-skel { background: var(--gray-950, #0c0a09); }
    .sh-skel-in { width: 100%; max-width: 56rem; margin: 0 auto; display: grid; gap: 1rem; }
    .sh-bone { border-radius: .9rem; background: linear-gradient(100deg, rgb(120 113 108 / .12) 30%, rgb(200 150 62 / .22) 50%, rgb(120 113 108 / .12) 70%);
        background-size: 250% 100%; animation: sh-shimmer 1.3s ease-in-out infinite; }
    .dark .sh-bone { background-image: linear-gradient(100deg, rgb(255 255 255 / .06) 30%, rgb(200 150 62 / .18) 50%, rgb(255 255 255 / .06) 70%); }
    .sh-bone.t { height: 1.75rem; width: 40%; }
    .sh-bone.s { height: .9rem; width: 65%; }
    .sh-bone.hero { height: min(42vh, 22rem); }
    .sh-skel-row { display: grid; grid-template-columns: repeat(auto-fill, minmax(10rem, 1fr)); gap: 1rem; }
    .sh-skel-row .sh-bone { height: 6.5rem; }
    @keyframes sh-shimmer { from { background-position: 100% 0; } to { background-position: -50% 0; } }

    /* Shared shimmer for anything waiting on an image or a server reply */
    .sh-shimmer { position: relative; overflow: hidden; }
    .sh-shimmer::after { content: ''; position: absolute; inset: 0; background: linear-gradient(100deg, transparent 30%, rgb(255 255 255 / .35) 50%, transparent 70%);
        background-size: 250% 100%; animation: sh-shimmer 1.3s ease-in-out infinite; pointer-events: none; }

    @media (prefers-reduced-motion: reduce) {
        .fi-main > *, .sh-skel, .sh-bone, .sh-shimmer::after { animation: none !important; }
        html.sh-nav .fi-main > :not(.sh-skel) { filter: none; }
        @view-transition { navigation: none; }
    }
</style>
<script>
(() => {
    if (window.__shLoading) return;
    window.__shLoading = true;
    let timer = null;
    const skeleton = () => {
        const d = document.createElement('div');
        d.className = 'sh-skel'; d.setAttribute('aria-hidden', 'true');
        d.innerHTML = '<div class="sh-skel-in"><div class="sh-bone t"></div><div class="sh-bone s"></div>'
            + '<div class="sh-bone hero"></div><div class="sh-skel-row"><div class="sh-bone"></div><div class="sh-bone"></div><div class="sh-bone"></div></div></div>';
        return d;
    };
    const start = () => {
        clearTimeout(timer);
        // Fast pages never flash a skeleton.
        timer = setTimeout(() => {
            document.documentElement.classList.add('sh-nav');
            const main = document.querySelector('.fi-main');
            if (main && !main.querySelector(':scope > .sh-skel')) main.prepend(skeleton());
            document.documentElement.setAttribute('aria-busy', 'true');
        }, 140);
    };
    const done = () => {
        clearTimeout(timer);
        document.documentElement.classList.remove('sh-nav');
        document.documentElement.removeAttribute('aria-busy');
        document.querySelectorAll('.sh-skel').forEach((s) => s.remove());
    };
    // Tapped tab lights up right away.
    document.addEventListener('click', (e) => {
        const a = e.target.closest('.sh-appnav a');
        if (!a) return;
        a.parentElement.querySelectorAll('.on').forEach((x) => x.classList.remove('on'));
        a.classList.add('on');
    });
    document.addEventListener('livewire:navigate', (e) => { if (!e.defaultPrevented) start(); });
    document.addEventListener('livewire:navigated', done);
    // Full page loads: plain same-origin links and ordinary forms (sign out). Not beforeunload,
    // which also fires for mailto: and app links that never leave the page.
    document.addEventListener('click', (e) => {
        const a = e.target.closest('a[href]');
        if (!a || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey) return;
        if (a.target || a.hasAttribute('download') || a.hasAttribute('wire:navigate') || a.hasAttribute('wire:navigate.hover')) return;
        const url = new URL(a.href, location.href);
        if (url.origin !== location.origin || (url.pathname === location.pathname && url.search === location.search)) return;
        start();
    });
    document.addEventListener('submit', (e) => {
        const f = e.target;
        if (!e.defaultPrevented && f instanceof HTMLFormElement && ![...f.attributes].some((x) => x.name.startsWith('wire:'))) start();
    });
    window.addEventListener('pageshow', done);
})();
</script>
