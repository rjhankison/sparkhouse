<x-filament-panels::page>
    <x-filament::section heading="Rooms on the plan" description="Named exactly as the Gramercy floor plan labels them. Every room the app suggests is one of these." id="rooms">
        @if ($planImage)
            <a href="{{ $planImage }}" class="sh-planimg" title="Open the plan full size"><img src="{{ $planImage }}" alt="Gramercy floor plan, main floor and upstairs" loading="lazy"></a>
        @endif
        <div class="sh-rooms">
            @foreach ($planRooms as $r)
                <div class="sh-room" id="{{ $r['anchor'] }}">
                    <p class="sh-room-name">{{ $r['name'] }}</p>
                    <p class="sh-muted">{{ $r['floor'] }}@if ($r['size']) · {{ $r['size'] }}@endif</p>
                    @if (! empty($r['note']))<p class="sh-muted">{{ $r['note'] }}</p>@endif
                    @if ($r['items'])<p class="sh-room-items">Looking for: {{ implode(', ', $r['items']) }}</p>@endif
                </div>
            @endforeach
        </div>
    </x-filament::section>

    @if ($photos->isEmpty())
        <x-filament::section>
            Photos haven't been downloaded yet. Run <code>php artisan sparkhouse:fetch-house-photos</code>.
        </x-filament::section>
    @else
        <div class="sh-house">
            @if ($cover)
                <figure class="sh-cover">
                    <img src="{{ $cover['url'] }}" alt="{{ $cover['caption'] }}">
                    <figcaption>Early access {{ $early }} · Move-in {{ $moveIn }}</figcaption>
                </figure>
            @endif

            @if ($planUrl)
                <x-filament::section heading="Floor plan" description="Veridian Gramercy plan. Page 2 has the first and second floors." collapsible>
                    <object data="{{ $planUrl }}#page=2" type="application/pdf" class="sh-pdf">
                        <a href="{{ $planUrl }}" target="_blank" rel="noopener">Open the floor plan PDF</a>
                    </object>
                    <p class="sh-muted"><a class="underline" href="{{ $planUrl }}" target="_blank" rel="noopener">Open the PDF full screen</a></p>
                </x-filament::section>
            @endif

            <x-filament::section heading="Photos" description="From the rental listing; saved here so they stay after it comes down.">
                <div class="sh-grid">
                    @foreach ($photos as $p)
                        <figure>
                            <a href="{{ $p['url'] }}" target="_blank" rel="noopener"><img src="{{ $p['url'] }}" alt="{{ $p['caption'] }}" loading="lazy"></a>
                            <figcaption>
                                {{ $p['caption'] }}
                                @if (! empty($p['rooms']))<span class="sh-muted"> · {{ implode(', ', $p['rooms']) }}</span>@endif
                            </figcaption>
                        </figure>
                    @endforeach
                </div>
            </x-filament::section>
        </div>
    @endif
    <style>
        .sh-house { display: grid; gap: 1.5rem; }
        .sh-planimg img { width: 100%; max-height: 80vh; object-fit: contain; background: #fff; border-radius: .75rem; margin-bottom: 1rem; }
        .sh-rooms { display: grid; gap: .75rem; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); }
        .sh-room { padding: .75rem .9rem; border-radius: .75rem; border: 1px solid rgb(120 113 108 / .25); scroll-margin-top: 5rem; transition: box-shadow .3s, border-color .3s; }
        .sh-room:target { border-color: #1d6b52; box-shadow: 0 0 0 3px rgb(29 107 82 / .25); animation: sh-pulse 1.6s ease-out 1; }
        @keyframes sh-pulse { 0% { box-shadow: 0 0 0 0 rgb(200 150 62 / .6); } 100% { box-shadow: 0 0 0 3px rgb(29 107 82 / .25); } }
        .sh-room-name { font-weight: 700; }
        .sh-room-items { font-size: .85rem; margin-top: .35rem; }
        .sh-cover { margin: 0; position: relative; }
        .sh-cover img { width: 100%; max-height: 420px; object-fit: cover; border-radius: 1rem; }
        .sh-cover figcaption { position: absolute; left: 1rem; bottom: 1rem; background: rgb(0 0 0 / .6); color: #fff; padding: .35rem .7rem; border-radius: .5rem; font-size: .9rem; }
        .sh-pdf { width: 100%; height: 70vh; border-radius: .5rem; }
        .sh-grid { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); }
        .sh-grid figure { margin: 0; }
        .sh-grid img { width: 100%; aspect-ratio: 4 / 3; object-fit: cover; border-radius: .75rem; }
        .sh-grid figcaption, .sh-muted { font-size: .85rem; opacity: .75; margin-top: .35rem; }
    </style>
</x-filament-panels::page>
