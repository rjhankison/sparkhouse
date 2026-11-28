@php
    $photos = collect($getState() ?? []);
@endphp
<div class="sh-photos">
    @foreach ($photos as $p)
        <figure>
            <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($p['path']) }}" target="_blank" rel="noopener">
                <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($p['path']) }}" alt="{{ $p['caption'] }}" loading="lazy">
            </a>
            <figcaption>{{ $p['caption'] }}@if (! empty($p['unconfirmed'])) <span class="sh-unconf">unconfirmed room</span>@endif</figcaption>
        </figure>
    @endforeach
</div>
<style>
    .sh-photos { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(240px, 1fr)); }
    .sh-photos figure { margin: 0; }
    .sh-photos img { width: 100%; aspect-ratio: 4 / 3; object-fit: cover; border-radius: .75rem; }
    .sh-photos figcaption { font-size: .85rem; opacity: .75; margin-top: .35rem; }
    .sh-unconf { font-size: .7rem; border: 1px solid currentColor; border-radius: .3rem; padding: 0 .3rem; margin-left: .25rem; }
</style>
