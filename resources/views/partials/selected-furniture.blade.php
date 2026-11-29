{{-- "Furniture selected": what Rich chose for each code, in plan order, with its photos as a gallery. --}}
@if ($selected->isNotEmpty())
    <section class="sf">
        <p class="sf-head">Furniture selected <span>{{ $selected->count() }}</span></p>
        @foreach ($selected as $p)
            @php
                $sel = $p->selection();
                $g = 'sel-'.strtolower(str_replace('.', '-', $p->code));
            @endphp
            <div class="sf-row">
                <div class="sf-pic">
                    @forelse ($sel['photos'] as $k => $src)
                        <a href="{{ $src }}" {{ $attr }}="{{ $g }}" data-caption="{{ $p->code }} · {{ $sel['title'] }}" data-cap="{{ $p->code }} · {{ $sel['title'] }}" @if ($k) hidden @endif>
                            <img src="{{ $src }}" alt="{{ $sel['title'] }}" loading="lazy">
                            @if (! $k && count($sel['photos']) > 1)<em>{{ count($sel['photos']) }}</em>@endif
                        </a>
                    @empty
                        <span class="sf-none">✓</span>
                    @endforelse
                </div>
                <div class="sf-text">
                    <span class="sf-code">{{ $p->code }}</span>
                    <strong>{{ $sel['title'] }}</strong>
                    <span class="sf-meta">{{ collect([$sel['size'], $edit && $sel['price'] !== null ? '$'.$sel['price'] : null, $sel['from']])->filter()->implode(' · ') }}</span>
                    @if ($edit && $sel['note'])<span class="sf-meta">{{ $sel['note'] }}</span>@endif
                    <span class="sf-links">
                        @if ($sel['url'])<a href="{{ $sel['url'] }}" target="_blank" rel="noopener">Link</a>@endif
                        @if ($edit)<button type="button" wire:click="mountAction('selectPiece', { piece: {{ $p->id }} })">Edit</button>@endif
                    </span>
                </div>
            </div>
        @endforeach
    </section>
    <style>
        .sf { display: grid; gap: .55rem; border: 1px solid rgb(29 107 82 / .35); background: rgb(29 107 82 / .06); border-radius: .9rem; padding: .8rem; }
        .sf-head { font-weight: 700; margin: 0; } .sf-head span { font-size: .8rem; padding: .05rem .45rem; border-radius: 999px; background: #1d6b52; color: #fff; margin-left: .3rem; }
        .sf-row { display: grid; grid-template-columns: 4.5rem minmax(0, 1fr); gap: .7rem; align-items: start; }
        .sf-pic a { position: relative; display: block; } .sf-pic a[hidden] { display: none; }
        .sf-pic img, .sf-none { width: 4.5rem; height: 4.5rem; object-fit: cover; border-radius: .55rem; display: grid; place-items: center; background: rgb(29 107 82 / .12); color: #1d6b52; font-weight: 800; }
        .sf-pic em { position: absolute; left: .2rem; top: .2rem; font-style: normal; font-size: .65rem; font-weight: 700; background: rgb(0 0 0 / .6); color: #fff; border-radius: 999px; padding: 0 .35rem; }
        .sf-text { display: grid; gap: .1rem; font-size: .88rem; line-height: 1.35; overflow-wrap: anywhere; }
        .sf-code { font-size: .72rem; font-weight: 800; color: #1d6b52; }
        .sf-meta { opacity: .75; font-size: .8rem; }
        .sf-links { display: flex; gap: .8rem; font-size: .8rem; font-weight: 600; } .sf-links a, .sf-links button { color: #1d6b52; text-decoration: underline; }
    </style>
@endif
