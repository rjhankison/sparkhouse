<x-filament-panels::page>
    <div class="sw-wrap">
        <div class="sw-top">
            <span class="sw-left">{{ $left }} {{ \Illuminate\Support\Str::plural('match', $left) }} to go</span>
            @if (count($items) > 1)
                <select wire:model.live="itemId" class="sw-select" aria-label="Looking for">
                    <option value="">Everything</option>
                    @foreach ($items as $id => $name)
                        <option value="{{ $id }}">{{ $name }}</option>
                    @endforeach
                </select>
            @endif
            @if ($lastId && ! $askFor)
                <button type="button" wire:click="undo" class="sw-undo">Undo</button>
            @endif
        </div>

        @if ($askFor && $card)
            {{-- Why not? --}}
            <div class="sw-sheet" wire:key="ask-{{ $card->id }}">
                <div class="sw-sheet-head">
                    @if ($card->image_url)<img src="{{ $card->image_url }}" alt="" referrerpolicy="no-referrer">@endif
                    <div>
                        <p class="sw-kicker">Passed on</p>
                        <p class="sw-sheet-title">{{ $card->title }}</p>
                    </div>
                </div>
                <p class="sw-q">What didn't you like? Pick any that fit.</p>
                <div class="sw-chips">
                    @foreach ($reasonOptions as $key => $label)
                        <button type="button" wire:click="toggleReason('{{ $key }}')"
                                class="sw-chip {{ in_array($key, $reasons, true) ? 'on' : '' }}"
                                aria-pressed="{{ in_array($key, $reasons, true) ? 'true' : 'false' }}">{{ $label }}</button>
                    @endforeach
                </div>
                <textarea wire:model="note" rows="2" class="sw-note" placeholder="Anything else? (optional)"></textarea>
                <div class="sw-sheet-actions">
                    <button type="button" wire:click="undo" class="sw-btn ghost">Undo</button>
                    <button type="button" wire:click="saveFeedback" class="sw-btn primary">{{ $reasons || $note ? 'Save and next' : 'Skip' }}</button>
                </div>
            </div>
        @elseif ($card)
            @php
                $fit = $card->fit ?? null;
                $fitClass = match ($fit['status'] ?? null) { 'fits' => 'ok', 'tight' => 'warn', 'too_big' => 'bad', default => 'muted' };
            @endphp
            <div class="sw-card" wire:key="card-{{ $card->id }}"
                 x-data="{ dx: 0, x0: null, gone: 0,
                    down(e) { this.x0 = e.clientX; e.target.setPointerCapture?.(e.pointerId) },
                    move(e) { if (this.x0 !== null) this.dx = e.clientX - this.x0 },
                    up() { if (this.x0 === null) return; this.x0 = null;
                        if (this.dx > 110) this.go(1); else if (this.dx < -110) this.go(-1); else this.dx = 0 },
                    go(d) { this.gone = d; this.dx = d * 600; setTimeout(() => d > 0 ? $wire.keep({{ $card->id }}) : $wire.decline({{ $card->id }}), 180) } }"
                 x-on:keydown.window.arrow-right="go(1)" x-on:keydown.window.arrow-left="go(-1)"
                 :style="`transform: translateX(${dx}px) rotate(${dx / 25}deg); transition: ${x0 === null ? 'transform .2s ease-out' : 'none'}`">
                <div class="sw-photo" x-on:pointerdown="down($event)" x-on:pointermove="move($event)" x-on:pointerup="up()" x-on:pointercancel="up()">
                    @if ($card->image_url)
                        <img src="{{ $card->image_url }}" alt="{{ $card->title }}" referrerpolicy="no-referrer" draggable="false">
                    @else
                        <div class="sw-nophoto">No photo yet</div>
                    @endif
                    <span class="sw-stamp keep" :style="`opacity: ${Math.max(0, dx) / 110}`">KEEP</span>
                    <span class="sw-stamp nope" :style="`opacity: ${Math.max(0, -dx) / 110}`">PASS</span>
                    <span class="sw-price">{{ $card->priceLabel() }}</span>
                    <span class="sw-score" title="Match score">{{ $card->score }}</span>
                </div>
                <div class="sw-body">
                    <p class="sw-kicker">{{ $card->wishlistItem?->name }}</p>
                    <h2 class="sw-title"><a href="{{ $card->url }}" target="_blank" rel="noopener">{{ $card->title }}</a></h2>
                    <p class="sw-meta">{{ $card->location }} · found {{ $card->first_seen_at?->diffForHumans() }}</p>
                    <div class="sw-badges">
                        @if ($card->suggested_room)<span class="sw-badge room">{{ $card->suggested_room }}</span>@endif
                        @if ($fit)<span class="sw-badge {{ $fitClass }}">{{ $fit['label'] }}</span>@endif
                        @if ($card->weight_limit_lbs)<span class="sw-badge">Holds {{ $card->weight_limit_lbs }} lb</span>@endif
                    </div>
                    @if (! empty($fit['notes']))
                        <p class="sw-fit">{{ implode(' ', $fit['notes']) }}</p>
                    @endif
                    @if ($card->suggestion)<p class="sw-idea">{{ $card->suggestion }}</p>@endif
                    @if ($card->reasons)
                        <ul class="sw-why">@foreach (array_slice($card->reasons, 0, 6) as $r)<li>{{ $r }}</li>@endforeach</ul>
                    @endif
                </div>
            </div>
            <div class="sw-actions">
                <button type="button" class="sw-round nope" wire:click="decline({{ $card->id }})" aria-label="Pass">
                    <x-filament::icon icon="heroicon-m-x-mark" class="h-8 w-8" />
                </button>
                <a class="sw-round open" href="{{ $card->url }}" target="_blank" rel="noopener" aria-label="Open on Craigslist">
                    <x-filament::icon icon="heroicon-m-arrow-top-right-on-square" class="h-6 w-6" />
                </a>
                <button type="button" class="sw-round keep" wire:click="keep({{ $card->id }})" aria-label="Keep">
                    <x-filament::icon icon="heroicon-m-heart" class="h-8 w-8" />
                </button>
            </div>
            <p class="sw-hint">Swipe the photo, tap the buttons, or use the arrow keys.</p>
        @else
            <x-filament::section>
                <p class="sw-done">All caught up. New matches show up here after each search.</p>
                <p class="sw-meta"><a class="underline" href="{{ \App\Filament\Resources\Listings\ListingResource::getUrl() }}">See everything you kept</a></p>
            </x-filament::section>
        @endif
    </div>

    <style>
        .sw-wrap { max-width: 28rem; margin: 0 auto; display: grid; gap: 1rem; }
        .sw-top { display: flex; gap: .75rem; align-items: center; flex-wrap: wrap; }
        .sw-left { font-weight: 600; margin-right: auto; }
        .sw-select { border-radius: .5rem; font-size: .875rem; padding: .35rem 2rem .35rem .6rem; border: 1px solid rgb(120 113 108 / .35); background: transparent; }
        .sw-undo { font-size: .875rem; text-decoration: underline; }
        .sw-card { border-radius: 1.25rem; overflow: hidden; background: var(--color-white, #fff); box-shadow: 0 10px 30px rgb(0 0 0 / .12); touch-action: pan-y; user-select: none; }
        .dark .sw-card { background: rgb(41 37 36); }
        .sw-photo { position: relative; aspect-ratio: 4 / 3; background: rgb(120 113 108 / .15); cursor: grab; touch-action: pan-y; }
        .sw-photo img { width: 100%; height: 100%; object-fit: cover; pointer-events: none; }
        .sw-nophoto { display: grid; place-items: center; height: 100%; color: rgb(120 113 108); }
        .sw-stamp { position: absolute; top: 1rem; padding: .2rem .6rem; border: 3px solid; border-radius: .4rem; font-weight: 800; font-size: 1.5rem; letter-spacing: .05em; opacity: 0; }
        .sw-stamp.keep { left: 1rem; color: #16a34a; transform: rotate(-12deg); }
        .sw-stamp.nope { right: 1rem; color: #dc2626; transform: rotate(12deg); }
        .sw-price, .sw-score { position: absolute; bottom: .75rem; padding: .2rem .6rem; border-radius: 999px; background: rgb(0 0 0 / .65); color: #fff; font-weight: 700; }
        .sw-price { left: .75rem; }
        .sw-score { right: .75rem; }
        .sw-body { padding: 1rem 1.1rem 1.25rem; display: grid; gap: .5rem; }
        .sw-kicker { font-size: .75rem; text-transform: uppercase; letter-spacing: .06em; color: rgb(120 113 108); }
        .sw-title { font-size: 1.15rem; font-weight: 700; line-height: 1.3; }
        .sw-meta { font-size: .85rem; color: rgb(120 113 108); }
        .sw-badges { display: flex; flex-wrap: wrap; gap: .4rem; }
        .sw-badge { font-size: .75rem; font-weight: 600; padding: .15rem .55rem; border-radius: 999px; background: rgb(120 113 108 / .15); }
        .sw-badge.room { background: rgb(16 185 129 / .15); color: rgb(4 120 87); }
        .sw-badge.ok { background: rgb(22 163 74 / .15); color: rgb(21 128 61); }
        .sw-badge.warn { background: rgb(245 158 11 / .2); color: rgb(180 83 9); }
        .sw-badge.bad { background: rgb(220 38 38 / .15); color: rgb(185 28 28); }
        .sw-fit, .sw-idea { font-size: .875rem; line-height: 1.45; }
        .sw-why { font-size: .8rem; color: rgb(120 113 108); list-style: disc; padding-left: 1.1rem; }
        .sw-actions { display: flex; justify-content: center; gap: 1.5rem; align-items: center; }
        .sw-round { display: grid; place-items: center; width: 4rem; height: 4rem; border-radius: 999px; background: var(--color-white, #fff); box-shadow: 0 4px 14px rgb(0 0 0 / .12); }
        .dark .sw-round { background: rgb(41 37 36); }
        .sw-round.open { width: 3rem; height: 3rem; color: rgb(120 113 108); }
        .sw-round.nope { color: #dc2626; }
        .sw-round.keep { color: #16a34a; }
        .sw-hint { text-align: center; font-size: .75rem; color: rgb(120 113 108); }
        .sw-sheet { border-radius: 1.25rem; padding: 1.1rem; background: var(--color-white, #fff); box-shadow: 0 10px 30px rgb(0 0 0 / .12); display: grid; gap: .85rem; }
        .dark .sw-sheet { background: rgb(41 37 36); }
        .sw-sheet-head { display: flex; gap: .75rem; align-items: center; }
        .sw-sheet-head img { width: 4rem; height: 3rem; object-fit: cover; border-radius: .5rem; }
        .sw-sheet-title { font-weight: 600; line-height: 1.3; }
        .sw-q { font-weight: 600; }
        .sw-chips { display: flex; flex-wrap: wrap; gap: .5rem; }
        .sw-chip { padding: .45rem .8rem; border-radius: 999px; font-size: .875rem; border: 1px solid rgb(120 113 108 / .4); }
        .sw-chip.on { background: rgb(29 107 82); border-color: rgb(29 107 82); color: #fff; }
        .sw-note { width: 100%; border-radius: .6rem; border: 1px solid rgb(120 113 108 / .35); background: transparent; padding: .5rem .65rem; font-size: .9rem; }
        .sw-sheet-actions { display: flex; justify-content: space-between; }
        .sw-btn { padding: .55rem 1.1rem; border-radius: .6rem; font-weight: 600; }
        .sw-btn.primary { background: rgb(29 107 82); color: #fff; }
        .sw-btn.ghost { text-decoration: underline; }
        .sw-done { font-weight: 600; margin-bottom: .25rem; }
    </style>
</x-filament-panels::page>
