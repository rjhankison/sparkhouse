@php
    use App\Support\Dim;
    use Illuminate\Support\Facades\Storage;
    use Illuminate\Support\Str;
    $plan = collect($room->style_images ?? [])->first(fn ($p) => str_contains($p, '-plan.'));
    $planUrl = $plan ? Storage::disk('public')->url($plan) : null;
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
    <title>{{ $room->name }} wish list</title>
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
        .photos { display: flex; gap: .5rem; overflow-x: auto; scroll-snap-type: x mandatory; margin: 0 -16px; padding: 0 16px; }
        .photos a { flex: 0 0 auto; scroll-snap-align: start; }
        .photos img { height: 9.5rem; width: auto; aspect-ratio: 3 / 2; object-fit: cover; border-radius: .7rem; display: block; background: var(--line); }
        .counter { position: sticky; top: 0; z-index: 5; margin: 0 -16px; padding: calc(.55rem + env(safe-area-inset-top)) 16px .55rem; background: color-mix(in srgb, var(--bg) 92%, transparent); backdrop-filter: blur(8px); border-bottom: 1px solid var(--line); font-size: .95rem; }
        .counter strong { color: var(--accent); font-size: 1.15rem; }
        .piece.done { opacity: .55; }
        .piece.done .strip { display: none; }
        .muted-badge { background: var(--line); color: var(--muted); }
        .chips a.done { background: var(--line); color: var(--muted); }
        .chips { display: flex; flex-wrap: wrap; gap: .4rem; }
        .chips a { padding: .2rem .6rem; border-radius: 999px; font-size: .8rem; font-weight: 700; background: var(--soft); color: var(--accent); text-decoration: none; }
        main > *, .piece > * { min-width: 0; }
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
        input, textarea { font: inherit; font-size: 16px; width: 100%; padding: .6rem .7rem; border-radius: .6rem; border: 1px solid var(--line); background: var(--bg); color: var(--ink); }
        textarea { min-height: 4.5rem; resize: vertical; }
        .row { display: grid; grid-template-columns: 1fr 7rem; gap: .6rem; }
        button[type=submit] { font: inherit; font-weight: 700; padding: .7rem; border: 0; border-radius: 999px; background: var(--accent); color: var(--accent-ink); }
        button[disabled] { opacity: .6; }
        .err { color: #b42318; font-size: .85rem; font-weight: 600; }
        .ok { color: var(--accent); font-weight: 700; }
        .hp { position: absolute; left: -9999px; width: 1px; height: 1px; overflow: hidden; }
        .previews { display: flex; gap: .4rem; }
        .previews img { width: 4rem; height: 4rem; object-fit: cover; border-radius: .4rem; }
        footer { color: var(--muted); font-size: .8rem; text-align: center; }
        .lb { position: fixed; inset: 0; background: rgb(12 10 9 / .94); display: grid; place-items: center; z-index: 10; padding: 3.5rem .5rem calc(3.5rem + env(safe-area-inset-bottom)); }
        .lb[hidden] { display: none; }
        .lb img { max-width: 100%; max-height: 100%; object-fit: contain; border-radius: .3rem; }
        .lb button { position: fixed; background: rgb(255 255 255 / .18); color: #fff; border: 0; border-radius: 999px; font: inherit; font-weight: 700; padding: .5rem .9rem; }
        .lb .x { top: calc(.7rem + env(safe-area-inset-top)); right: .7rem; } .lb .p { left: .5rem; top: 50%; } .lb .n { right: .5rem; top: 50%; }
        .lb p { position: fixed; left: 0; right: 0; bottom: 0; margin: 0; padding: .8rem 1rem calc(.8rem + env(safe-area-inset-bottom)); color: #fff; background: linear-gradient(transparent, rgb(0 0 0 / .85)); font-size: .9rem; }
    </style>
</head>
<body>
<main>
    <header>
        @if ($link->isHouse())<a href="/share/{{ $link->token }}" style="color:var(--accent);font-weight:600;text-decoration:none">‹ The whole house</a>@endif
        <h1>{{ $room->name }}: what we're looking for</h1>
        <p class="lede" style="margin-top:.2rem">{{ config('sparkhouse.address') }} · {{ \App\Support\PlanRooms::ROOMS[$room->name]['size'] ?? '' }}</p>
        <p class="lede">Each numbered piece is a spot on the plan. If you spot one secondhand (Facebook Marketplace, a thrift store, a garage sale), tap <strong>I found one</strong> and send a link or a few photos. Thank you!</p>
    </header>

    @if (! $room->reviewed)
        <p class="thanks" style="border-color:var(--line);background:transparent;font-weight:500">Rich hasn't planned this room yet, so details may change. Finds are still welcome.</p>
    @endif
    <x-room-photos :photos="$photos" attr="data-lb" />

    @if (request('sent'))
        <p class="thanks" id="sent">Got it, thank you! Rich just got a notification.</p>
    @endif

    @if ($planUrl)
        <a class="plan" href="{{ $planUrl }}" data-lb="plan" data-cap="{{ $room->name }} plan, to scale (1 square = 1 ft)"><img src="{{ $planUrl }}" alt="{{ $room->name }} plan with numbered pieces"><span>The plan, with the numbers below · tap to zoom</span></a>
    @endif

    @php
        $needed = $pieces->filter->stillNeeded()->count();
    @endphp
    <div class="counter" aria-live="polite"><strong>{{ $needed }}</strong> of {{ $pieces->count() }} pieces still needed in {{ \App\Support\PlanRooms::the($room->name) }}</div>
    @include('partials.selected-furniture', ['selected' => $pieces->filter(fn ($p) => $p->status === 'selected'), 'attr' => 'data-lb', 'edit' => false])
    <nav class="chips" aria-label="Pieces">
        @foreach ($pieces as $p)<a href="#{{ \App\Models\Piece::anchor($p->code) }}" class="{{ $p->stillNeeded() ? '' : 'done' }}">{{ $p->stillNeeded() ? '' : '✓ ' }}{{ $p->code }}</a>@endforeach
    </nav>

    @foreach ($pieces as $p)
        @php
            $gallery = 'ex-'.strtolower(str_replace('.', '-', $p->code));
        @endphp
        <section class="piece {{ $p->stillNeeded() ? '' : 'done' }}" id="{{ \App\Models\Piece::anchor($p->code) }}">
            <div>
                <span class="code">{{ $p->code }}</span>
                @if ($p->status === 'selected')<span class="badge">✓ Found</span>@elseif ($p->status === 'not_needed')<span class="badge muted-badge">Not needed</span>@elseif ($p->haveIt())<span class="badge">Already have one</span>@endif
                <h2>{{ $p->name }}</h2>
            </div>
            @if ($p->parts)
                @foreach ($p->parts as $part)<p class="meta">{{ $part['name'] }}@if (! empty($part['size'])): {{ Dim::rewrite($part['size']) }}@endif</p>@endforeach
            @elseif ($p->sizeLabel())
                <p class="meta"><strong>Size:</strong> {{ $p->sizeLabel() }}</p>
            @endif
            @if ($p->look_for)<p class="meta"><strong>Look for:</strong> {{ Dim::rewrite($p->look_for) }}</p>@endif
            @if ($link->show_budget && $p->budget)<p class="meta"><span class="badge">Up to ${{ $p->budget }}</span></p>@endif
            @if ($p->examples->isNotEmpty())
                <div>
                    <p class="muted" style="margin:0 0 .35rem">The look (examples, not for sale)</p>
                    <div class="strip">
                        @foreach ($p->examples as $e)
                            @foreach ($e->gallery() as $k => $src)
                                <a href="{{ $src }}" data-lb="{{ $gallery }}" data-cap="{{ $e->title }}" @if ($k) hidden @endif><img src="{{ $src }}" alt="{{ $e->title }}" loading="lazy"></a>
                            @endforeach
                        @endforeach
                    </div>
                </div>
            @else
                <p class="muted">Examples of the look coming soon.</p>
            @endif
            @if (! $p->stillNeeded())
                <p class="muted">{{ $p->status === 'selected' ? 'Rich already found this one. Thank you!' : ($p->status === 'not_needed' ? 'Not needed anymore.' : 'Already covered.') }}</p>
            @else
                <details class="find">
                    <summary>I found one</summary>
                    <form method="post" action="{{ $post }}" enctype="multipart/form-data" data-find>
                        @csrf
                        <input type="hidden" name="code" value="{{ $p->code }}">
                        <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
                        <label>Link to it <input type="url" name="url" inputmode="url" placeholder="https://…" maxlength="2048"></label>
                        <label>Or photos (up to 3) <input type="file" name="photos[]" accept="image/*" multiple data-photos></label>
                        <div class="previews" data-previews></div>
                        <div class="row">
                            <label>Your name <input type="text" name="from_name" maxlength="80" autocomplete="given-name" data-name></label>
                            <label>Price $ <input type="number" name="price" min="0" max="100000" inputmode="numeric"></label>
                        </div>
                        <label>Anything else? <textarea name="note" maxlength="1000" placeholder="Where it is, size, condition…"></textarea></label>
                        <p class="err" data-err hidden></p>
                        <button type="submit">Send to Rich</button>
                    </form>
                </details>
            @endif
        </section>
    @endforeach

    <footer>A private link from Rich. Please don't share it further.</footer>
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

    // Remember her name between finds.
    let saved = ''; try { saved = localStorage.getItem('find-name') || ''; } catch (_) {}
    document.querySelectorAll('[data-name]').forEach((i) => { if (saved && !i.value) i.value = saved; });

    // Phone photos are big: shrink them to 2000px JPEGs before sending, so uploads are quick and small.
    const shrink = (file) => new Promise((resolve) => {
        if (!file.type.startsWith('image/')) return resolve(file);
        const url = URL.createObjectURL(file), im = new Image();
        im.onload = () => {
            const k = Math.min(1, 2000 / Math.max(im.naturalWidth, im.naturalHeight));
            const c = document.createElement('canvas'); c.width = Math.round(im.naturalWidth * k); c.height = Math.round(im.naturalHeight * k);
            c.getContext('2d').drawImage(im, 0, 0, c.width, c.height); URL.revokeObjectURL(url);
            c.toBlob((b) => resolve(b ? new File([b], (file.name || 'photo').replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' }) : file), 'image/jpeg', .85);
        };
        im.onerror = () => { URL.revokeObjectURL(url); resolve(file); };
        im.src = url;
    });
    document.querySelectorAll('[data-photos]').forEach((input) => input.addEventListener('change', () => {
        const box = input.closest('form').querySelector('[data-previews]'); box.innerHTML = '';
        [...input.files].slice(0, 3).forEach((f) => { const i = document.createElement('img'); i.src = URL.createObjectURL(f); i.alt = ''; box.appendChild(i); });
    }));
    document.querySelectorAll('form[data-find]').forEach((form) => form.addEventListener('submit', async (e) => {
        e.preventDefault();
        const err = form.querySelector('[data-err]'), btn = form.querySelector('button[type=submit]');
        const files = [...form.querySelector('[data-photos]').files];
        err.hidden = true;
        if (!form.url.value.trim() && !files.length) { err.textContent = 'Add a link or at least one photo.'; err.hidden = false; return; }
        if (files.length > 3) { err.textContent = 'Up to 3 photos, please.'; err.hidden = false; return; }
        btn.disabled = true; btn.textContent = 'Sending…';
        const fd = new FormData(form); fd.delete('photos[]');
        for (const f of files) fd.append('photos[]', await shrink(f));
        try { localStorage.setItem('find-name', form.from_name.value.trim()); } catch (_) {}
        try {
            const res = await fetch(form.action, { method: 'POST', body: fd, headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content } });
            if (res.ok) { form.innerHTML = '<p class="ok">Sent. Thank you! Rich just got a notification.</p>'; return; }
            const j = await res.json().catch(() => ({}));
            err.textContent = res.status === 429 ? 'That\'s a lot of finds at once. Please try again in a bit.'
                : (j.errors ? Object.values(j.errors).flat()[0] : 'Something went wrong. Please try again.');
        } catch (_) { err.textContent = 'No connection. Please try again.'; }
        err.hidden = false; btn.disabled = false; btn.textContent = 'Send to Rich';
    }));
})();
</script>
</body>
</html>
