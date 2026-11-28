{{-- Installed (standalone) app only: iOS hides the browser's back button, so give the app its own. --}}
<nav class="sh-appnav" aria-label="App navigation">
    <button type="button" onclick="history.length > 1 ? history.back() : (location.href = '/swipe')" aria-label="Back">
        <x-filament::icon icon="heroicon-o-chevron-left" class="h-6 w-6" /><span>Back</span>
    </button>
    <a href="/swipe" class="{{ request()->is('swipe') ? 'on' : '' }}"><x-filament::icon icon="heroicon-o-hand-thumb-up" class="h-6 w-6" /><span>Swipe</span></a>
    <a href="/listings" class="{{ request()->is('listings*') ? 'on' : '' }}"><x-filament::icon icon="heroicon-o-sparkles" class="h-6 w-6" /><span>Matches</span></a>
    <a href="/rooms" class="{{ request()->is('rooms*') ? 'on' : '' }}"><x-filament::icon icon="heroicon-o-home-modern" class="h-6 w-6" /><span>Rooms</span></a>
    <a href="/" class="{{ request()->is('/') ? 'on' : '' }}"><x-filament::icon icon="heroicon-o-squares-2x2" class="h-6 w-6" /><span>Home</span></a>
</nav>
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
