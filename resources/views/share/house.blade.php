@php
    use App\Support\PlanRooms;
    use Illuminate\Support\Facades\Storage;
    $post = url('/share/'.$link->token.'/finds');
@endphp
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="robots" content="noindex, nofollow">
    <meta name="referrer" content="no-referrer">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Thrifty thrifting…</title>
    <meta property="og:title" content="Thrifty thrifting…">
    <style>
        :root { --bg: #f7f5f2; --card: #fff; --ink: #1c1917; --muted: #78716c; --line: rgb(120 113 108 / .22); --accent: #1d6b52; --accent-ink: #fff; --soft: rgb(29 107 82 / .08); --rust: #a4532b; }
        @media (prefers-color-scheme: dark) { :root { --bg: #151311; --card: #1f1c19; --ink: #f5f5f4; --muted: #a8a29e; --line: rgb(214 211 209 / .15); --accent: #4fae8a; --accent-ink: #0c0a09; --soft: rgb(79 174 138 / .12); } }
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--bg); color: var(--ink); font: 16px/1.5 -apple-system, BlinkMacSystemFont, "Segoe UI", Inter, sans-serif; -webkit-text-size-adjust: 100%; }
        main { grid-template-columns: minmax(0, 1fr); max-width: 720px; margin: 0 auto; padding: calc(1rem + env(safe-area-inset-top)) 16px calc(2rem + env(safe-area-inset-bottom)); display: grid; gap: 1rem; }
        h1 { font-size: 1.6rem; line-height: 1.2; margin: .25rem 0 0; }
        .lede { color: var(--muted); margin: .35rem 0 0; }
        .thanks { background: var(--soft); border: 1px solid var(--accent); border-radius: .8rem; padding: .8rem 1rem; font-weight: 600; }
        .plan { display: grid; gap: .3rem; color: var(--muted); font-size: .8rem; }
        .plan img { width: 100%; background: #fff; border-radius: .7rem; border: 1px solid var(--line); }
        .chips { display: flex; flex-wrap: wrap; gap: .4rem; }
        .chips a { padding: .2rem .6rem; border-radius: 999px; font-size: .8rem; font-weight: 700; background: var(--soft); color: var(--accent); text-decoration: none; }
        .piece { background: var(--card); border: 1px solid var(--line); border-radius: .9rem; padding: .9rem; display: grid; gap: .6rem; scroll-margin-top: 1rem; }
        .code { display: inline-block; font-weight: 800; font-size: .85rem; padding: .15rem .5rem; border-radius: .45rem; background: var(--accent); color: var(--accent-ink); margin-bottom: .3rem; }
        h2 { font-size: 1.1rem; line-height: 1.3; margin: 0; }
        .meta { font-size: .9rem; margin: 0; overflow-wrap: anywhere; }
        .muted { color: var(--muted); font-size: .85rem; }
        .badge { display: inline-block; font-size: .75rem; font-weight: 700; padding: .1rem .5rem; border-radius: 999px; background: var(--soft); color: var(--accent); }
        .strip { display: flex; gap: .55rem; overflow-x: auto; scroll-snap-type: x mandatory; padding-bottom: .2rem; }
        .strip a { flex: 0 0 auto; width: 8.5rem; scroll-snap-align: start; }
        .strip img { width: 8.5rem; aspect-ratio: 3 / 4; object-fit: cover; border-radius: .6rem; background: var(--line); display: block; }
        details.find summary { list-style: none; cursor: pointer; text-align: center; padding: .65rem; border-radius: 999px; font-weight: 700; background: var(--accent); color: var(--accent-ink); }
        details.find summary::-webkit-details-marker { display: none; }
        details.find[open] summary { background: transparent; color: var(--accent); border: 1px solid var(--accent); }
        form { display: grid; gap: .6rem; margin-top: .7rem; }
        label { display: grid; gap: .25rem; font-size: .85rem; font-weight: 600; }
        input, textarea, select { font: inherit; font-size: 16px; width: 100%; padding: .6rem .7rem; border-radius: .6rem; border: 1px solid var(--line); background: var(--bg); color: var(--ink); }
        textarea { min-height: 4.5rem; resize: vertical; }
        .row { display: grid; grid-template-columns: 1fr 7rem; gap: .6rem; }
        button[type=submit] { font: inherit; font-weight: 700; padding: .7rem; border: 0; border-radius: 999px; background: var(--accent); color: var(--accent-ink); }
        button[disabled] { opacity: .6; }
        .err { color: #b42318; font-size: .85rem; font-weight: 600; }
        .ok { color: var(--accent); font-weight: 700; }
        .hp { position: absolute; left: -9999px; width: 1px; height: 1px; overflow: hidden; }
        .previews { display: flex; gap: .4rem; }
        .previews img { width: 4rem; height: 4rem; object-fit: cover; border-radius: .4rem; }
        .piece.fun { border-style: dashed; border-color: var(--accent); }
        footer { color: var(--muted); font-size: .8rem; text-align: center; }
        .lb { position: fixed; inset: 0; background: rgb(12 10 9 / .94); display: grid; place-items: center; z-index: 10; padding: 3.5rem .5rem calc(3.5rem + env(safe-area-inset-bottom)); }
        .lb[hidden] { display: none; }
        .lb img { max-width: 100%; max-height: 100%; object-fit: contain; border-radius: .3rem; }
        .lb button { position: fixed; background: rgb(255 255 255 / .18); color: #fff; border: 0; border-radius: 999px; font: inherit; font-weight: 700; padding: .5rem .9rem; }
        .lb .x { top: calc(.7rem + env(safe-area-inset-top)); right: .7rem; } .lb .p { left: .5rem; top: 50%; } .lb .n { right: .5rem; top: 50%; }
        .lb p { position: fixed; left: 0; right: 0; bottom: 0; margin: 0; padding: .8rem 1rem calc(.8rem + env(safe-area-inset-bottom)); color: #fff; background: linear-gradient(transparent, rgb(0 0 0 / .85)); font-size: .9rem; }
        .rooms { display: grid; gap: .75rem; grid-template-columns: repeat(auto-fill, minmax(min(100%, 300px), 1fr)); }
        .room { display: grid; grid-template-columns: 5.5rem 1fr auto; gap: .8rem; align-items: center; background: var(--card); border: 1px solid var(--line); border-radius: .9rem; padding: .6rem; color: inherit; text-decoration: none; }
        .room img, .room .ph { width: 5.5rem; height: 5.5rem; object-fit: cover; border-radius: .6rem; background: var(--soft); }
        .room h2 { font-size: 1.05rem; }
        .room .go { color: var(--accent); font-size: 1.6rem; font-weight: 700; padding-right: .3rem; }
        .room.later { opacity: .45; filter: grayscale(1); background: transparent; }
        .addr { margin: .5rem 0 0; font-size: .95rem; }
        .photos { display: flex; gap: .5rem; overflow-x: auto; scroll-snap-type: x mandatory; margin: 0 -16px; padding: 0 16px; }
        .photos a { flex: 0 0 auto; scroll-snap-align: start; }
        .photos img { height: 11rem; width: auto; aspect-ratio: 3 / 2; object-fit: cover; border-radius: .7rem; display: block; background: var(--line); }
        .need { display: block; font-size: .9rem; margin: .1rem 0; } .need b { color: var(--accent); font-size: 1.05rem; }
        .total { background: var(--card); border: 1px solid var(--line); border-radius: .9rem; padding: .7rem 1rem; font-size: 1rem; }
        .total b { color: var(--accent); font-size: 1.3rem; }
        .floor { font-size: .75rem; font-weight: 800; letter-spacing: .07em; text-transform: uppercase; color: var(--muted); margin: .5rem 0 -.25rem; }
    </style>
</head>
<body>
<main>
    <header>
        <h1>The new house: what we're looking for</h1>
        <p class="addr"><strong>{{ config('sparkhouse.address') }}</strong><br>Moving in {{ \Illuminate\Support\Carbon::parse(config('sparkhouse.early_access'))->format('M j') }} to {{ \Illuminate\Support\Carbon::parse(config('sparkhouse.move_in'))->format('M j') }}: things can go in from {{ \Illuminate\Support\Carbon::parse(config('sparkhouse.early_access'))->format('D, M j') }}, official move-in around {{ \Illuminate\Support\Carbon::parse(config('sparkhouse.move_in'))->format('M j') }}.</p>
        <p class="lede">Tap a room to see what it needs, the sizes that fit, and examples of the look. If you spot something secondhand, tap <strong>I found one</strong> on that piece and send a link or a few photos. Saw something fun and not sure where it goes? Use <a href="#fun-find">Fun find</a> at the bottom. Thank you!</p>
    </header>

    @if ($photos)
        <div class="photos">
            @foreach ($photos as $ph)
                <a href="{{ $ph['url'] }}" data-lb="house" data-cap="{{ $ph['caption'] }}"><img src="{{ $ph['url'] }}" alt="{{ $ph['caption'] }}" loading="lazy"></a>
            @endforeach
        </div>
        <p class="muted" style="margin-top:-.5rem">{{ count($photos) }} photos from the listing · tap to flip through</p>
    @endif

    @if ($plan)
        <a class="plan" href="{{ $plan }}" data-lb="plan" data-cap="Floor plan: main floor and upstairs"><img src="{{ $plan }}" alt="Floor plan, main floor and upstairs"><span>Floor plan · tap to zoom</span></a>
    @endif

    @php
        $allNeed = $rooms->sum(fn ($r) => $r->pieces->filter->stillNeeded()->count());
    @endphp
    <p class="total"><b>{{ $allNeed }}</b> pieces still needed across {{ $rooms->count() }} rooms</p>

    @foreach ($rooms->groupBy(fn ($r) => PlanRooms::ROOMS[$r->name]['floor'] ?? 'Other') as $floor => $group)
        <p class="floor">{{ $floor }}</p>
        <div class="rooms">
            @foreach ($group as $r)
                @php
                    $card = collect($r->style_images ?? [])->first(fn ($p) => ! str_contains($p, '-plan.'));
                    $kept = $r->pieces->sum(fn ($p) => $p->examples->count());
                    $need = $r->pieces->filter->stillNeeded()->count();
                    $size = PlanRooms::ROOMS[$r->name]['size'] ?? null;
                @endphp
                <a class="room {{ $r->reviewed ? '' : 'later' }}" href="{{ $link->roomPath($r) }}">
                    @if ($card)<img src="{{ Storage::disk('public')->url($card) }}" alt="" loading="lazy">@else<span class="ph"></span>@endif
                    <span>
                        <strong style="display:block;font-size:1.05rem">{{ $r->name }}</strong>
                        <span class="need"><b>{{ $need }}</b> of {{ $r->pieces->count() }} still needed</span>
                        <span class="muted">{{ collect([$size, ! $r->reviewed ? 'not planned yet' : ($kept ? $kept.' '.\Illuminate\Support\Str::plural('example', $kept) : null)])->filter()->implode(' · ') }}</span>
                    </span>
                    <span class="go" aria-hidden="true">›</span>
                </a>
            @endforeach
        </div>
    @endforeach

    <section class="piece fun" id="fun-find">
        <div><span class="code">Fun find</span><h2>Found something fun?</h2>
        <p class="muted" style="margin:.2rem 0 0">Not sure where it would go, or it's not on any list? Send it anyway. Rich will figure out where it fits.</p></div>
        <details class="find">
            <summary>Send a fun find</summary>
            @include('share.partials.find-form', ['post' => $post, 'rooms' => $rooms, 'placeholder' => 'What caught your eye? Where it is, size, condition…'])
        </details>
    </section>

    <footer>A link from Rich. Thank you for helping!</footer>
</main>

<div class="lb" id="lb" hidden role="dialog" aria-modal="true" aria-label="Photo">
    <img alt="">
    <button type="button" class="x" aria-label="Close">✕ Close</button>
    <button type="button" class="p" aria-label="Previous">‹</button>
    <button type="button" class="n" aria-label="Next">›</button>
    <p></p>
</div>

<script>
(() => {
    // Photo viewer: links sharing a data-lb name form one gallery (hidden links hold extra photos).
    const lb = document.getElementById('lb'), img = lb.querySelector('img'), cap = lb.querySelector('p');
    let set = [], at = 0;
    const show = (i) => { at = (i + set.length) % set.length; img.src = set[at].href; cap.textContent = (set.length > 1 ? `${at + 1} / ${set.length} · ` : '') + (set[at].dataset.cap || ''); lb.querySelector('.p').hidden = lb.querySelector('.n').hidden = set.length < 2; };
    document.addEventListener('click', (e) => {
        const a = e.target.closest('a[data-lb]');
        if (a) { e.preventDefault(); set = [...document.querySelectorAll('a[data-lb]')].filter((x) => x.dataset.lb === a.dataset.lb); show(set.indexOf(a)); lb.hidden = false; return; }
        if (e.target.closest('#lb .x') || e.target === lb) lb.hidden = true;
        if (e.target.closest('#lb .p')) show(at - 1);
        if (e.target.closest('#lb .n')) show(at + 1);
    });
    let x0 = null;
    lb.addEventListener('touchstart', (e) => { x0 = e.touches[0].clientX; }, { passive: true });
    lb.addEventListener('touchend', (e) => { if (x0 === null || set.length < 2) return; const dx = e.changedTouches[0].clientX - x0; x0 = null; if (Math.abs(dx) > 50) show(at + (dx < 0 ? 1 : -1)); }, { passive: true });
    document.addEventListener('keydown', (e) => { if (lb.hidden) return; if (e.key === 'Escape') lb.hidden = true; if (e.key === 'ArrowLeft') show(at - 1); if (e.key === 'ArrowRight') show(at + 1); });

    @include('share.partials.find-script')
})();
</script>
</body>
</html>
