{{-- Gallery of the room itself: a big first photo and thumbnails; every photo opens in the swipeable viewer.
     $attr is the data attribute the page's viewer reads (data-gallery in the app, data-lb on shared pages). --}}
@props(['photos', 'attr' => 'data-gallery', 'name' => 'room-photos'])
@if ($photos)
    <div class="rp">
        @foreach ($photos as $k => $ph)
            <a href="{{ $ph['url'] }}" {{ $attr }}="{{ $name }}" data-caption="{{ $ph['caption'] }}" data-cap="{{ $ph['caption'] }}" class="{{ $k ? 'rp-thumb' : 'rp-main' }}">
                <img src="{{ $ph['url'] }}" alt="{{ $ph['caption'] }}" loading="{{ $k ? 'lazy' : 'eager' }}">
                @if (! $k)<span class="rp-cap">{{ $ph['caption'] }}@if (count($photos) > 1) · {{ count($photos) }} photos @endif</span>@endif
            </a>
        @endforeach
    </div>
    <style>
        .rp { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: .4rem; }
        .rp a { position: relative; display: block; border-radius: .7rem; overflow: hidden; background: rgb(120 113 108 / .15); }
        .rp-main { grid-column: 1 / -1; }
        .rp-main img { width: 100%; aspect-ratio: 16 / 10; object-fit: cover; display: block; }
        .rp-thumb img { width: 100%; aspect-ratio: 1; object-fit: cover; display: block; }
        .rp-cap { position: absolute; left: 0; right: 0; bottom: 0; padding: 1.4rem .7rem .5rem; color: #fff; font-size: .82rem; font-weight: 600; background: linear-gradient(transparent, rgb(0 0 0 / .7)); }
    </style>
@endif
