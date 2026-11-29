<!doctype html>
<html lang="en">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"></head>
<body style="margin:0;background:#f7f5f2;font-family:-apple-system,BlinkMacSystemFont,'Segoe UI',Inter,Arial,sans-serif;color:#1c1917">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f7f5f2"><tr><td align="center" style="padding:24px 12px">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px">
    <tr><td style="padding:0 4px 16px">
        <p style="margin:0;font-size:13px;font-weight:700;letter-spacing:.06em;text-transform:uppercase;color:#1d6b52">Upthrift</p>
        <h1 style="margin:6px 0 8px;font-size:24px;line-height:1.25">
            @if ($welcome)
                Hi {{ \Illuminate\Support\Str::before($user->name, ' ') }}, {{ $matches->isNotEmpty() ? 'your matches are in' : 'the search is on' }}
            @else
                New finds for you
            @endif
        </h1>
        <p style="margin:0;font-size:15px;line-height:1.5;color:#57534e">
            @if ($matches->isNotEmpty())
                Upthrift searched Craigslist {{ $user->area_label ? 'around '.$user->area_label : 'near you' }} and scored what it found for price, quality and your style. Swipe right to keep, left to pass. It learns from every swipe.
            @else
                Nothing strong turned up on the first pass {{ $user->area_label ? 'around '.$user->area_label : '' }}. Upthrift checks again every couple of hours and will email you when good matches show up.
            @endif
        </p>
    </td></tr>
    @foreach ($matches as $m)
        <tr><td style="padding:6px 0">
          <div style="background:#fff;border:1px solid #e7e5e4;border-radius:14px;overflow:hidden">
            <a href="{{ $matchUrl($m) }}" style="display:block;text-decoration:none;color:inherit">
                <table role="presentation" width="100%" cellpadding="0" cellspacing="0"><tr>
                    @if ($m->image_url)
                        <td width="112" style="width:112px"><img src="{{ $m->image_url }}" width="112" height="112" alt="" style="display:block;width:112px;height:112px;object-fit:cover"></td>
                    @endif
                    <td style="padding:10px 14px;vertical-align:top">
                        <p style="margin:0 0 2px;font-size:15px;font-weight:700;line-height:1.3">{{ \Illuminate\Support\Str::limit($m->title, 70) }}</p>
                        <p style="margin:0 0 4px;font-size:14px;color:#1d6b52;font-weight:700">{{ $m->priceLabel() }} <span style="color:#78716c;font-weight:400">· {{ $m->wishlistItem?->name }}{{ $m->location ? ' · '.$m->location : '' }}</span></p>
                        @if ($m->detailList())
                            <p style="margin:0 0 4px;font-size:13px;color:#44403c">{{ implode(' · ', array_values($m->detailList())) }}</p>
                        @endif
                        <p style="margin:0;font-size:13px;color:#78716c;line-height:1.4">{{ \Illuminate\Support\Str::limit(implode(' · ', array_slice($m->reasons ?? [], 0, 3)), 110) }}</p>
                    </td>
                </tr></table>
            </a>
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="border-top:1px solid #f0eeec"><tr>
                <td style="padding:10px 14px;font-size:14px">
                    <a href="{{ $contactUrl($m) }}" style="display:inline-block;background:#1d6b52;color:#fff;text-decoration:none;font-weight:700;padding:8px 16px;border-radius:999px">Contact seller</a>
                    @if ($sms = $smsUrl($m))
                        <a href="{{ $sms }}" style="display:inline-block;margin-left:8px;color:#1d6b52;font-weight:700;text-decoration:none;padding:8px 4px">Text seller</a>
                    @endif
                    @if ($m->url)
                        <a href="{{ $m->url }}" style="display:inline-block;margin-left:8px;color:#57534e;text-decoration:none;padding:8px 4px">View listing</a>
                    @endif
                </td>
            </tr></table>
          </div>
        </td></tr>
    @endforeach
    <tr><td align="center" style="padding:18px 0 8px">
        <a href="{{ $swipeUrl }}" style="display:inline-block;background:#1d6b52;color:#fff;text-decoration:none;font-weight:700;font-size:16px;padding:13px 28px;border-radius:999px">Start swiping</a>
    </td></tr>
    <tr><td align="center" style="padding:4px 0 0;font-size:13px;color:#78716c">
        Not quite your taste? <a href="{{ $styleUrl }}" style="color:#1d6b52">See your style guide</a> and recalibrate anytime.
    </td></tr>
</table>
</td></tr></table>
</body>
</html>
