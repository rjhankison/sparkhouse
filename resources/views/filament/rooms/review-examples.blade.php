<x-filament-panels::page>
    @php
        $labels = ['all' => 'All'] + \App\Models\WishlistExample::STATUSES;
    @endphp
    <div class="shr">
        <nav class="shr-tabs" aria-label="Filter">
            @foreach ($labels as $key => $label)
                <button type="button" wire:click="$set('show', '{{ $key }}')" class="{{ $show === $key ? 'on' : '' }}">{{ $label }} <span>{{ $counts[$key] ?? 0 }}</span></button>
            @endforeach
        </nav>

        @foreach ($pieces as $p)
            @php($examples = $p->examples->when($show !== 'all', fn ($c) => $c->where('status', $show)))
            @continue($examples->isEmpty() && $show !== 'all')
            @php($gallery = 'rv-'.strtolower(str_replace('.', '-', $p->code)))
            <section class="shr-piece" id="{{ \App\Models\Piece::anchor($p->code) }}">
                <h2><span class="shp-code">{{ $p->code }}</span> {{ $p->name }}
                    @if ($p->sizeLabel())<small>{{ $p->sizeLabel() }}</small>@endif
                    @if ($p->wishlistItems->isEmpty())<small>· not on the wishlist</small>@elseif ($p->wishlistItems->every(fn ($i) => ! $i->active))<small>· not searching now</small>@endif
                </h2>
                @if ($examples->isEmpty())
                    <p class="shr-muted">No examples for this code yet.</p>
                @endif
                <div class="shr-grid">
                    @foreach ($examples as $e)
                        <figure class="shr-card {{ $e->status }}" wire:key="ex-{{ $e->id }}">
                            @foreach ($e->gallery() as $k => $src)
                                <a href="{{ $src }}" data-gallery="{{ $gallery }}" data-caption="{{ $p->code }} · {{ $e->title }}" data-link="{{ $e->url }}" @if ($k) hidden @endif>
                                    <img src="{{ $src }}" alt="{{ $e->title }}" loading="lazy">
                                </a>
                            @endforeach
                            <figcaption>
                                <span>{{ $e->title }}</span>
                                @if ($e->url)<a class="underline shr-muted" href="{{ $e->url }}" target="_blank" rel="noopener">Source{{ $e->store ? ': '.$e->store : '' }}</a>@endif
                                <span class="shr-actions">
                                    <button type="button" class="keep {{ $e->status === 'kept' ? 'on' : '' }}" wire:click="setStatus({{ $e->id }}, '{{ $e->status === 'kept' ? 'suggested' : 'kept' }}')" wire:loading.attr="disabled">{{ $e->status === 'kept' ? '✓ Kept' : 'Keep' }}</button>
                                    <button type="button" class="skip {{ $e->status === 'skipped' ? 'on' : '' }}" wire:click="setStatus({{ $e->id }}, '{{ $e->status === 'skipped' ? 'suggested' : 'skipped' }}')" wire:loading.attr="disabled">{{ $e->status === 'skipped' ? 'Skipped' : 'Skip' }}</button>
                                </span>
                            </figcaption>
                        </figure>
                    @endforeach
                </div>
            </section>
        @endforeach
    </div>
    <style>
        .shr { display: grid; gap: 1.25rem; }
        .shr-tabs { display: flex; flex-wrap: wrap; gap: .4rem; }
        .shr-tabs button { padding: .35rem .8rem; border-radius: 999px; font-weight: 600; font-size: .85rem; border: 1px solid rgb(120 113 108 / .3); }
        .shr-tabs button.on { background: #1d6b52; border-color: #1d6b52; color: #fff; }
        .shr-tabs span { opacity: .7; font-weight: 500; margin-left: .15rem; }
        .shr-piece h2 { font-weight: 700; font-size: 1.05rem; display: flex; flex-wrap: wrap; gap: .5rem; align-items: baseline; margin-bottom: .6rem; scroll-margin-top: 5rem; }
        .shr-piece h2 small { font-weight: 500; font-size: .82rem; opacity: .7; }
        .shp-code { font-weight: 800; font-size: .85rem; padding: .2rem .5rem; border-radius: .5rem; background: #1d6b52; color: #fff; }
        .shr-grid { display: grid; gap: .9rem; grid-template-columns: repeat(auto-fill, minmax(min(100%, 230px), 1fr)); }
        .shr-card { margin: 0; display: grid; gap: .45rem; padding: .4rem; border-radius: .8rem; border: 2px solid transparent; }
        .shr-card.kept { border-color: #1d6b52; background: rgb(29 107 82 / .06); }
        .shr-card.skipped { opacity: .45; }
        .shr-card a[hidden] { display: none; }
        .shr-card img { width: 100%; aspect-ratio: 3 / 4; object-fit: cover; border-radius: .6rem; background: rgb(120 113 108 / .12); }
        .shr-card figcaption { display: grid; gap: .35rem; font-size: .88rem; line-height: 1.35; }
        .shr-muted { font-size: .8rem; opacity: .7; }
        .shr-actions { display: flex; gap: .5rem; }
        .shr-actions button { flex: 1; padding: .5rem; border-radius: 999px; font-weight: 700; font-size: .85rem; border: 1px solid rgb(120 113 108 / .35); }
        .shr-actions .keep { border-color: #1d6b52; color: #1d6b52; }
        .shr-actions .keep.on { background: #1d6b52; color: #fff; }
        .shr-actions .skip.on { background: rgb(120 113 108 / .2); }
    </style>
</x-filament-panels::page>
