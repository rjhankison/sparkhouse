{{-- Pinterest picks from the design book; "Use as example" makes one a reference look for matching. --}}
<div class="sh-picks">
    @foreach ($picks as $p)
        @php($chosen = in_array($p['image_url'], $chosenUrls, true))
        <figure class="sh-pick {{ $chosen ? 'on' : '' }}">
            <a href="{{ $p['src'] }}" title="Open full size"><img src="{{ $p['src'] }}" alt="{{ $p['why'] }}" loading="lazy"></a>
            <figcaption>
                <span>{{ $p['why'] }}</span>
                <span class="sh-pick-actions">
                    @if ($chosen)
                        <button type="button" class="sh-pick-btn on" wire:click="dropPick('{{ $p['key'] }}')">✓ Your example</button>
                    @else
                        <button type="button" class="sh-pick-btn" wire:click="usePick('{{ $p['key'] }}')">Use as example</button>
                    @endif
                    @if ($p['source_url'])<a class="underline" href="{{ $p['source_url'] }}" target="_blank" rel="noopener">More like it</a>@endif
                </span>
            </figcaption>
        </figure>
    @endforeach
</div>
<style>
    .sh-picks { display: grid; gap: .9rem; grid-template-columns: repeat(auto-fill, minmax(160px, 1fr)); }
    .sh-pick { margin: 0; display: grid; gap: .4rem; border-radius: .75rem; padding: .35rem; border: 2px solid transparent; }
    .sh-pick.on { border-color: #1d6b52; background: rgb(29 107 82 / .06); }
    .sh-pick img { width: 100%; aspect-ratio: 3 / 4; object-fit: cover; border-radius: .55rem; background: rgb(120 113 108 / .12); }
    .sh-pick figcaption { display: grid; gap: .35rem; font-size: .8rem; line-height: 1.35; }
    .sh-pick-actions { display: flex; flex-wrap: wrap; gap: .5rem; align-items: center; }
    .sh-pick-btn { padding: .3rem .65rem; border-radius: 999px; font-weight: 600; font-size: .78rem; border: 1px solid #1d6b52; color: #1d6b52; }
    .sh-pick-btn.on { background: #1d6b52; color: #fff; }
</style>
