<x-filament-panels::page>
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
