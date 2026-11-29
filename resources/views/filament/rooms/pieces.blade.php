{{-- What the room needs, by plan code: the piece, its examples (looks to aim for) and what can be bought
     (wishlist items and their best matches). Every photo opens in the in-app gallery. --}}
@php
    use App\Support\Dim;
    use Illuminate\Support\Str;
    $room = $getRecord();
    $pieces = $room->pieces()->with(['examples', 'wishlistItems' => fn ($q) => $q->orderBy('priority'), 'wishlistItems.listings' => fn ($q) => $q
        ->whereIn('status', ['new', 'interested', 'later', 'bought'])->orderByRaw("status = 'bought' desc, status = 'interested' desc")->orderByDesc('score')])->get();
    $coded = $pieces->flatMap(fn ($p) => $p->wishlistItems->pluck('id'))->unique();
    $loose = $room->wishlistItems()->whereNotIn('id', $coded)->where('active', true)->get();
    $reviewUrl = \App\Filament\Resources\Rooms\RoomResource::getUrl('examples', ['record' => $room]);
    $status = ['new' => 'New', 'interested' => 'Kept', 'later' => 'Later', 'bought' => 'Bought'];
@endphp
<div class="shp">
    @if ($pieces->isEmpty())
        <p class="shp-muted">No numbered pieces for this room yet. They come from the design book.</p>
    @else
        <nav class="shp-chips" aria-label="Codes in this room">
            @foreach ($pieces as $p)
                <a href="#{{ \App\Models\Piece::anchor($p->code) }}" class="shp-chip {{ $p->wishlistItems->isEmpty() ? 'own' : '' }}">{{ $p->code }}</a>
            @endforeach
        </nav>
    @endif

    @foreach ($pieces as $p)
        @php
            $items = $p->wishlistItems;
            $exGallery = 'ex-'.strtolower(str_replace('.', '-', $p->code));
            $kept = $p->examples->where('status', 'kept');
            $toReview = $p->examples->where('status', 'suggested')->count();
            $examples = $kept->filter(fn ($e) => $e->gallery());
            $plain = $kept->reject(fn ($e) => $e->gallery());
        @endphp
        <section class="shp-piece" id="{{ \App\Models\Piece::anchor($p->code) }}">
            <header class="shp-head">
                <span class="shp-code">{{ $p->code }}</span>
                <div>
                    <h3>{{ $p->name }}</h3>
                    @if ($p->parts)
                        <ul class="shp-parts">
                            @foreach ($p->parts as $part)<li>{{ $part['name'] }}@if (! empty($part['size'])): {{ Dim::rewrite($part['size']) }}@endif</li>@endforeach
                        </ul>
                    @elseif ($p->sizeLabel())
                        <p class="shp-size">{{ $p->sizeLabel() }}</p>
                    @endif
                    @if ($p->look_for)<p class="shp-look"><strong>Look for:</strong> {{ Dim::rewrite($p->look_for) }}</p>@endif
                    @if ($p->budget)<p class="shp-muted">Thrift budget up to ${{ $p->budget }}</p>@endif
                </div>
            </header>

            <div class="shp-block">
                <p class="shp-kicker">Examples <span class="shp-muted">· the look to aim for, not for sale</span></p>
                @if ($examples->isNotEmpty())
                    <div class="shp-strip">
                        @foreach ($examples as $e)
                            @foreach ($e->gallery() as $k => $src)
                                <a href="{{ $src }}" data-gallery="{{ $exGallery }}" data-caption="{{ $e->title }}" data-link="{{ $e->url }}" @if ($k) hidden @endif class="shp-thumb">
                                    <img src="{{ $src }}" alt="{{ $e->title }}" loading="lazy">
                                    @if (! $k)<span>{{ Str::limit($e->title, 60) }}</span>@endif
                                </a>
                            @endforeach
                        @endforeach
                    </div>
                @endif
                @foreach ($plain as $e)
                    <p class="shp-muted">@if ($e->url)<a class="underline" href="{{ $e->url }}" target="_blank" rel="noopener">{{ $e->title }}</a>@else{{ $e->title }}@endif</p>
                @endforeach
                @if ($kept->isEmpty())
                    <p class="shp-muted">No examples kept yet.</p>
                @endif
                @if ($toReview)
                    <a class="shp-review" href="{{ $reviewUrl }}#{{ \App\Models\Piece::anchor($p->code) }}" wire:navigate>{{ $toReview }} to review →</a>
                @endif
            </div>

            <div class="shp-block">
                <p class="shp-kicker">To buy</p>
                @forelse ($items as $item)
                    <div class="shp-item">
                        <p class="shp-item-head">
                            <a class="underline" href="{{ \App\Filament\Resources\WishlistItems\WishlistItemResource::getUrl('edit', ['record' => $item]) }}" wire:navigate>{{ $item->name }}</a>
                            @if ($item->bought_at)<span class="shp-badge ok">Bought</span>@elseif (! $item->active)<span class="shp-badge">Not searching</span>@endif
                            @if ($item->max_price)<span class="shp-muted">up to ${{ $item->max_price }}</span>@endif
                            @if ($item->pieces->count() > 1)<span class="shp-muted">· also {{ $item->pieces->where('id', '!=', $p->id)->pluck('code')->implode(', ') }}</span>@endif
                        </p>
                        @php($matches = $item->listings->take(6))
                        @if ($matches->isNotEmpty())
                            <div class="shp-strip">
                                @foreach ($matches as $l)
                                    @php($photos = $l->gallery())
                                    <figure class="shp-match">
                                        @forelse ($photos as $k => $src)
                                            <a href="{{ $src }}" data-gallery="l-{{ $l->id }}" data-caption="{{ $l->title }} · {{ $l->priceLabel() }}" data-link="{{ $l->url }}" @if ($k) hidden @endif class="shp-thumb">
                                                <img src="{{ $src }}" alt="{{ $l->title }}" loading="lazy">
                                                @if (! $k && count($photos) > 1)<em class="shp-count">{{ count($photos) }} photos</em>@endif
                                            </a>
                                        @empty
                                            <div class="shp-thumb shp-nophoto">No photo</div>
                                        @endforelse
                                        <figcaption>
                                            <a class="underline" href="{{ $l->url }}" target="_blank" rel="noopener">{{ Str::limit($l->title, 50) }}</a>
                                            <span class="shp-muted">{{ $l->priceLabel() }} · {{ $status[$l->status] ?? $l->status }}</span>
                                        </figcaption>
                                    </figure>
                                @endforeach
                            </div>
                        @else
                            <p class="shp-muted">No matches yet. @if ($item->active)The search keeps looking.@endif</p>
                        @endif
                    </div>
                @empty
                    <p class="shp-muted">Nothing on the wishlist for this one{{ preg_match("/Rich's|existing/i", $p->name) ? ': you already have it' : '' }}.</p>
                @endforelse
            </div>
        </section>
    @endforeach

    @if ($loose->isNotEmpty())
        <section class="shp-piece">
            <p class="shp-kicker">Also on the wishlist for {{ \App\Support\PlanRooms::the($room->name) }} (no code yet)</p>
            @foreach ($loose as $item)
                <p><a class="underline" href="{{ \App\Filament\Resources\WishlistItems\WishlistItemResource::getUrl('edit', ['record' => $item]) }}" wire:navigate>{{ $item->name }}</a></p>
            @endforeach
        </section>
    @endif
</div>
<style>
    .shp { display: grid; gap: 1rem; }
    .shp-chips { display: flex; flex-wrap: wrap; gap: .4rem; }
    .shp-chip { padding: .2rem .6rem; border-radius: 999px; font-size: .8rem; font-weight: 600; background: rgb(29 107 82 / .1); color: #1d6b52; }
    .shp-chip.own { background: rgb(120 113 108 / .12); color: rgb(120 113 108); }
    .shp-piece { border: 1px solid rgb(120 113 108 / .2); border-radius: .9rem; padding: .9rem; display: grid; gap: .8rem; scroll-margin-top: 6rem; }
    .shp-head { display: grid; grid-template-columns: auto 1fr; gap: .75rem; align-items: start; }
    .shp-head h3 { font-weight: 700; font-size: 1.05rem; line-height: 1.3; }
    .shp-code { font-weight: 800; font-size: .9rem; padding: .25rem .55rem; border-radius: .5rem; background: #1d6b52; color: #fff; white-space: nowrap; }
    .shp-size, .shp-look, .shp-parts { font-size: .88rem; margin-top: .15rem; }
    .shp-parts { list-style: disc; padding-left: 1.1rem; }
    .shp-kicker { font-size: .72rem; font-weight: 700; letter-spacing: .06em; text-transform: uppercase; margin-bottom: .35rem; }
    .shp-kicker .shp-muted { text-transform: none; letter-spacing: 0; font-weight: 500; }
    .shp-muted { font-size: .82rem; opacity: .7; }
    .shp-strip { display: flex; gap: .6rem; overflow-x: auto; scroll-snap-type: x mandatory; padding-bottom: .3rem; -webkit-overflow-scrolling: touch; }
    .shp-thumb { flex: 0 0 auto; width: 9.5rem; display: grid; gap: .3rem; scroll-snap-align: start; position: relative; font-size: .78rem; line-height: 1.3; }
    .shp-thumb[hidden] { display: none; }
    .shp-thumb img, .shp-nophoto { width: 9.5rem; aspect-ratio: 3 / 4; object-fit: cover; border-radius: .6rem; background: rgb(120 113 108 / .12); }
    .shp-nophoto { display: grid; place-items: center; font-size: .78rem; opacity: .6; }
    .shp-match { margin: 0; display: grid; gap: .3rem; width: 9.5rem; flex: 0 0 auto; font-size: .78rem; line-height: 1.3; scroll-snap-align: start; }
    .shp-match figcaption { display: grid; gap: .1rem; }
    .shp-count { position: absolute; left: .35rem; top: .35rem; font-style: normal; font-size: .68rem; font-weight: 700; padding: .1rem .4rem; border-radius: 999px; background: rgb(0 0 0 / .6); color: #fff; }
    .shp-item { display: grid; gap: .4rem; }
    .shp-item + .shp-item { border-top: 1px dashed rgb(120 113 108 / .25); padding-top: .6rem; }
    .shp-item-head { display: flex; flex-wrap: wrap; gap: .4rem; align-items: baseline; font-weight: 600; }
    .shp-badge { font-size: .7rem; padding: .05rem .45rem; border-radius: 999px; background: rgb(120 113 108 / .15); }
    .shp-review { display: inline-block; margin-top: .3rem; font-size: .82rem; font-weight: 700; color: #1d6b52; }
    .shp-badge.ok { background: rgb(29 107 82 / .15); color: #1d6b52; }
</style>
