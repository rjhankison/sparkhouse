<x-filament-panels::page>
    <style>
        .ms { display: grid; gap: 1rem; grid-template-columns: minmax(0, 1fr); }
        .ms-card { background: var(--card, white); border: 1px solid rgb(120 113 108 / .22); border-radius: .9rem; padding: 1rem; display: grid; gap: .6rem; min-width: 0; }
        .dark .ms-card { background: rgb(255 255 255 / .04); border-color: rgb(255 255 255 / .1); }
        .ms h2 { font-weight: 700; font-size: 1.05rem; margin: 0; }
        .ms-muted { color: rgb(120 113 108); font-size: .875rem; }
        .ms-styles { display: grid; gap: .75rem; grid-template-columns: repeat(auto-fill, minmax(min(100%, 220px), 1fr)); }
        .ms-style { border-radius: .8rem; overflow: hidden; border: 1px solid rgb(120 113 108 / .22); }
        .ms-swatch { display: flex; height: 3.5rem; } .ms-swatch span { flex: 1; }
        .ms-style div.b { padding: .6rem .75rem; } .ms-style strong { display: block; }
        .ms-chips { display: flex; flex-wrap: wrap; gap: .35rem; }
        .ms-chip { font-size: .8rem; font-weight: 600; padding: .15rem .55rem; border-radius: 999px; background: rgb(29 107 82 / .1); color: rgb(21 94 70); }
        .dark .ms-chip { color: rgb(110 231 183); }
        .ms-chip.no { background: rgb(180 35 24 / .08); color: rgb(160 40 30); }
        .dark .ms-chip.no { color: rgb(252 165 165); }
        .ms-items { display: grid; gap: .4rem; font-size: .9rem; }
        .ms-items div { display: flex; justify-content: space-between; gap: .75rem; border-bottom: 1px solid rgb(120 113 108 / .15); padding-bottom: .35rem; }
    </style>
    <div class="ms">
        <div class="ms-card">
            <h2>Your looks</h2>
            @if ($styles->isEmpty())
                <p class="ms-muted">No styles picked yet. Tap Recalibrate to pick up to 3.</p>
            @else
                <div class="ms-styles">
                    @foreach ($styles as $s)
                        <div class="ms-style">
                            <div class="ms-swatch">@foreach ($s['colors'] as $c)<span style="background: {{ $c }}"></span>@endforeach</div>
                            <div class="b"><strong>{{ $s['label'] }}</strong><span class="ms-muted">{{ $s['blurb'] }}</span></div>
                        </div>
                    @endforeach
                </div>
            @endif
            @if ($user->tall)<p class="ms-muted">Tall-friendly: deep seats, long sofas and roomy chairs score higher.</p>@endif
        </div>

        <div class="ms-card">
            <h2>What raises a match</h2>
            <p class="ms-muted">Listings that mention these score higher for style.</p>
            <div class="ms-chips">@forelse ($positive as $w)<span class="ms-chip">{{ $w }}</span>@empty<span class="ms-muted">Nothing yet.</span>@endforelse</div>
            <h2 style="margin-top:.4rem">What lowers a match</h2>
            <div class="ms-chips">@forelse ($negative as $w)<span class="ms-chip no">{{ $w }}</span>@empty<span class="ms-muted">Nothing yet.</span>@endforelse</div>
        </div>

        <div class="ms-card">
            <h2>Learned from your swipes</h2>
            @php
                $sw = $learned['swipes'] ?? ['keep' => 0, 'decline' => 0];
            @endphp
            <p class="ms-muted">{{ $sw['keep'] ?? 0 }} kept, {{ $sw['decline'] ?? 0 }} passed. The more you swipe, the better it gets.</p>
            @if (! empty($learned['likes']))
                <p class="ms-muted" style="margin:0">You tend to keep</p>
                <div class="ms-chips">@foreach (array_keys($learned['likes']) as $w)<span class="ms-chip">{{ $w }}</span>@endforeach</div>
            @endif
            @if (! empty($learned['dislikes']))
                <p class="ms-muted" style="margin:0">You tend to pass on</p>
                <div class="ms-chips">@foreach (array_keys($learned['dislikes']) as $w)<span class="ms-chip no">{{ $w }}</span>@endforeach</div>
            @endif
        </div>

        <div class="ms-card">
            <h2>Your search</h2>
            <p class="ms-muted">Searching Craigslist {{ $user->area_label ?: 'near you' }}, within {{ $user->radius_miles ?? 25 }} miles of {{ $user->postal }}, every couple of hours. Budget: {{ $budget }}.</p>
            <div class="ms-items">
                @foreach ($items as $i)
                    @php
                        $dims = collect(['W' => $i->max_length_in, 'D' => $i->max_width_in, 'H' => $i->max_height_in])->filter()->map(fn ($v, $k) => $k.' '.$v.'"')->implode(' · ');
                    @endphp
                    <div><span>{{ $i->name }}</span><span class="ms-muted">{{ collect([$i->max_price ? 'up to $'.$i->max_price : null, $dims ?: null])->filter()->implode(' · ') }}</span></div>
                @endforeach
            </div>
            <div><x-filament::button tag="a" size="sm" color="gray" :href="\App\Filament\Resources\WishlistItems\WishlistItemResource::getUrl('index')">Edit budgets and sizes</x-filament::button></div>
        </div>
    </div>
</x-filament-panels::page>
