<x-filament-panels::page>
    @if (empty($design))
        <x-filament::section>No design imported yet. Run <code>php artisan sparkhouse:import-design</code>.</x-filament::section>
    @else
        <div class="sh-style">
            <x-filament::section>
                <div class="sh-status {{ $confirmedCurrent ? 'ok' : 'todo' }}">
                    @if ($confirmedCurrent)
                        You confirmed this look on {{ \Carbon\Carbon::parse($confirmation['confirmed_at'])->timezone(config('sparkhouse.timezone'))->format('M j, g:i A') }}.
                    @elseif ($confirmation)
                        The style changed since you last confirmed it. Take a look and confirm again.
                    @else
                        Draft{{ !empty($design['status']) ? ' ('.$design['status'].')' : '' }}. Confirm it with the button above, or suggest a change.
                    @endif
                </div>
                <p class="sh-lede">{{ $style['summary'] ?? '' }}</p>
                @if (! empty($style['keywords']))
                    <div class="sh-chips">@foreach ($style['keywords'] as $k)<span>{{ $k }}</span>@endforeach</div>
                @endif
                @if ($references)
                    <p class="sh-muted">References: @foreach ($references as $r)<a class="underline" href="{{ $r['url'] }}" target="_blank" rel="noopener">{{ $r['label'] }}</a>@if (! $loop->last) · @endif @endforeach</p>
                @endif
            </x-filament::section>

            @if ($gallery)
                <x-filament::section heading="Inspiration" description="Pinterest finds that capture the look. Tap one to open the pin.">
                    @foreach ($gallery as $group)
                        <h3 class="sh-group">{{ $group['name'] }}</h3>
                        <div class="sh-masonry">
                            @foreach ($group['images'] as $img)
                                <a class="sh-pin" href="{{ $img['pin'] ?: $img['src'] }}" target="_blank" rel="noopener">
                                    <img src="{{ $img['src'] }}" alt="{{ $img['title'] }}" loading="lazy">
                                    @if ($img['title'] || $img['why'])
                                        <span class="sh-cap"><strong>{{ $img['title'] }}</strong>@if ($img['why'])<br>{{ $img['why'] }}@endif</span>
                                    @endif
                                </a>
                            @endforeach
                        </div>
                    @endforeach
                </x-filament::section>
            @endif

            <x-filament::section heading="Palette">
                <div class="sh-palette">
                    @foreach ($palette as $c)
                        <div class="sh-swatch">
                            <div class="chip" style="background: {{ $c['hex'] }}"></div>
                            <strong>{{ $c['name'] ?? $c['token'] ?? '' }}</strong>
                            <span class="sh-muted">{{ $c['hex'] }}@if (! empty($c['role'])) · {{ $c['role'] }}@endif</span>
                        </div>
                    @endforeach
                </div>
            </x-filament::section>

            @if ($finishes || $rules)
                <div class="sh-two">
                    @if ($finishes)
                        <x-filament::section heading="Already in the house" description="Finishes we design around.">
                            <dl class="sh-dl">
                                @foreach ($finishes as $k => $v)
                                    <dt>{{ ucfirst(str_replace('_', ' ', $k)) }}</dt><dd>{{ $v }}</dd>
                                @endforeach
                            </dl>
                        </x-filament::section>
                    @endif
                    @if ($rules)
                        <x-filament::section heading="Renter-friendly rules">
                            <ul class="sh-list">@foreach ($rules as $r)<li>{{ $r }}</li>@endforeach</ul>
                        </x-filament::section>
                    @endif
                </div>
            @endif

            <div class="sh-two">
                <x-filament::section heading="Materials">
                    <ul class="sh-list">
                        @foreach ($materials as $m)
                            <li><strong>{{ $m['name'] }}</strong>@if (! empty($m['use'])) for {{ $m['use'] }}@endif @if (! empty($m['why']))<br><span class="sh-muted">{{ $m['why'] }}</span>@endif</li>
                        @endforeach
                    </ul>
                </x-filament::section>
                <x-filament::section heading="How matches are scored for style" description="Listings that mention these get a boost or a mark-down.">
                    <p class="sh-label">Fits the look</p>
                    <div class="sh-chips good">@foreach ($fit['positive'] as $w)<span>{{ $w }}</span>@endforeach</div>
                    <p class="sh-label">Clashes</p>
                    <div class="sh-chips bad">@foreach ($fit['negative'] as $w)<span>{{ $w }}</span>@endforeach</div>
                </x-filament::section>
            </div>

            @if ($lighting)
                <x-filament::section heading="Lighting">
                    <p>{{ $lighting['plan'] ?? '' }} @if (! empty($lighting['color_temp_k']))<span class="sh-muted">({{ $lighting['color_temp_k'] }}K bulbs)</span>@endif</p>
                </x-filament::section>
            @endif

            @if ($feedback)
                <x-filament::section heading="Your notes" collapsible collapsed>
                    <ul class="sh-list">@foreach ($feedback as $f)<li>{{ $f['note'] }} <span class="sh-muted">· {{ \Carbon\Carbon::parse($f['at'])->timezone(config('sparkhouse.timezone'))->format('M j') }}</span></li>@endforeach</ul>
                </x-filament::section>
            @endif
        </div>
    @endif
    <style>
        .sh-style { display: grid; gap: 1.5rem; }
        .sh-two { display: grid; gap: 1.5rem; grid-template-columns: repeat(auto-fit, minmax(300px, 1fr)); }
        .sh-status { font-size: .9rem; padding: .5rem .75rem; border-radius: .5rem; margin-bottom: 1rem; }
        .sh-status.ok { background: rgb(16 185 129 / .12); }
        .sh-status.todo { background: rgb(245 158 11 / .15); }
        .sh-lede { font-size: 1.1rem; line-height: 1.6; }
        .sh-chips { display: flex; flex-wrap: wrap; gap: .4rem; margin: .75rem 0; }
        .sh-chips span { font-size: .8rem; padding: .15rem .55rem; border-radius: 999px; border: 1px solid rgb(128 128 128 / .35); }
        .sh-chips.good span { border-color: rgb(16 185 129 / .5); }
        .sh-chips.bad span { border-color: rgb(239 68 68 / .5); }
        .sh-palette { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); }
        .sh-swatch { display: grid; gap: .2rem; }
        .sh-swatch .chip { height: 72px; border-radius: .6rem; border: 1px solid rgb(0 0 0 / .1); }
        .sh-list { display: grid; gap: .6rem; }
        .sh-label { font-weight: 600; font-size: .85rem; margin-top: .5rem; }
        .sh-muted { font-size: .85rem; opacity: .7; }
        .sh-group { font-weight: 600; margin: 1.25rem 0 .6rem; }
        .sh-group:first-child { margin-top: 0; }
        .sh-masonry { columns: 4 220px; column-gap: .9rem; }
        .sh-pin { display: block; break-inside: avoid; margin-bottom: .9rem; }
        .sh-pin img { width: 100%; height: auto; border-radius: .75rem; display: block; }
        .sh-cap { display: block; font-size: .8rem; opacity: .8; margin-top: .3rem; line-height: 1.35; }
        .sh-dl { display: grid; grid-template-columns: max-content 1fr; gap: .4rem 1rem; }
        .sh-dl dt { font-weight: 600; font-size: .9rem; }
    </style>
</x-filament-panels::page>
