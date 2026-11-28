@php
    $images = collect($getState() ?? [])->map(fn ($p) => [
        'url' => \Illuminate\Support\Facades\Storage::disk('public')->url($p),
        'plan' => str_contains($p, '-plan.'),
        'name' => basename($p),
    ]);
    $cards = $images->reject(fn ($i) => $i['plan']);
    $plans = $images->filter(fn ($i) => $i['plan']);
@endphp
<div class="sh-gallery">
    @foreach ($cards as $img)
        <a href="{{ $img['url'] }}" target="_blank" rel="noopener" class="sh-card">
            <img src="{{ $img['url'] }}" alt="{{ $img['name'] }}" loading="lazy">
        </a>
    @endforeach
    @if ($plans->isNotEmpty())
        <details class="sh-plans">
            <summary>To-scale floor plan{{ $plans->count() > 1 ? 's' : '' }} (1 square = 1 ft)</summary>
            <div class="sh-plan-grid">
                @foreach ($plans as $img)
                    <a href="{{ $img['url'] }}" target="_blank" rel="noopener"><img src="{{ $img['url'] }}" alt="{{ $img['name'] }}" loading="lazy"></a>
                @endforeach
            </div>
        </details>
    @endif
    <p class="sh-note">First-pass design: the style and door and window positions are guesses until you confirm them.</p>
</div>
<style>
    .sh-gallery { display: grid; gap: 1rem; }
    .sh-card img { width: 100%; height: auto; border-radius: .75rem; border: 1px solid rgb(0 0 0 / .08); background: #fff; }
    .sh-plans summary { cursor: pointer; font-weight: 500; }
    .sh-plan-grid { display: grid; gap: 1rem; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); margin-top: .75rem; }
    .sh-plan-grid img { width: 100%; height: auto; background: #fff; border-radius: .5rem; }
    .sh-note { font-size: .85rem; opacity: .7; }
</style>
