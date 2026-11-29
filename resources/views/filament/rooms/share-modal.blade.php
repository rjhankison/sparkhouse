{{-- Share links for a room and the whole house, with Copy, Share (the phone's share sheet), Open and Turn off. --}}
<div class="shm">
    @foreach ($links as $row)
        @php
            $l = $row['link'];
            $url = $l->url();
        @endphp
        <div class="shm-row" wire:key="share-{{ $l->id }}" x-data="{ copied: false, off: false, url: @js($url),
            copy() {
                const done = () => { this.copied = true; setTimeout(() => this.copied = false, 1800); };
                if (navigator.clipboard && window.isSecureContext) { navigator.clipboard.writeText(this.url).then(done); return; }
                const t = this.$refs.box; t.select(); t.setSelectionRange(0, 9999); document.execCommand('copy'); done();
            } }">
            <p class="shm-title">{{ $row['title'] }}@if ($l->label) <span>for {{ $l->label }}</span>@endif</p>
            <input x-ref="box" class="shm-url" type="text" readonly value="{{ $url }}" @focus="$el.select()">
            <div class="shm-actions">
                <button type="button" class="pri" @click="copy()" x-text="copied ? 'Copied ✓' : 'Copy link'">Copy link</button>
                <button type="button" x-show="!!navigator.share" @click="navigator.share({ title: @js($row['title'].' wish list'), url })">Share…</button>
                <a href="{{ $url }}" target="_blank" rel="noopener">Open</a>
                <button type="button" class="warn" x-show="!off" @click="off = true">Turn off</button>
                <button type="button" class="warn on" x-show="off" x-cloak wire:click="turnOffShare({{ $l->id }})">Tap to confirm</button>
            </div>
            <p class="shm-meta">{{ $l->show_budget ? 'Shows budgets' : 'Budgets hidden' }} · {{ $l->last_used_at ? 'last opened '.$l->last_used_at->diffForHumans() : 'not opened yet' }}</p>
        </div>
    @endforeach
</div>
<style>
    .shm { display: grid; gap: 1rem; }
    .shm-row { display: grid; gap: .45rem; }
    .shm-title { font-weight: 700; font-size: .95rem; } .shm-title span { font-weight: 500; opacity: .65; }
    .shm-url { width: 100%; font: 500 .85rem ui-monospace, SFMono-Regular, Menlo, monospace; padding: .55rem .65rem; border-radius: .55rem; border: 1px solid rgb(120 113 108 / .35); background: rgb(120 113 108 / .08); color: inherit; }
    .shm-actions { display: flex; flex-wrap: wrap; gap: .4rem; }
    .shm-actions > * { font-size: .82rem; font-weight: 600; padding: .4rem .8rem; border-radius: 999px; border: 1px solid rgb(120 113 108 / .35); }
    .shm-actions .pri { background: #1d6b52; border-color: #1d6b52; color: #fff; }
    .shm-actions .warn { color: #b42318; border-color: rgb(180 35 24 / .4); }
    .shm-actions .warn.on { background: #b42318; color: #fff; }
    .shm-meta { font-size: .78rem; opacity: .65; }
</style>
