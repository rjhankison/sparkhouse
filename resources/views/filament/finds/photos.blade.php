@php($urls = $getRecord()->photoUrls())
<div style="display:flex;gap:.3rem">
    @foreach ($urls as $k => $u)
        <a href="{{ $u }}" data-gallery="find-{{ $getRecord()->id }}" data-caption="{{ $getRecord()->code }} · from {{ $getRecord()->fromLabel() }}" @if ($k) hidden @endif style="position:relative">
            <img src="{{ $u }}" alt="" style="width:4.5rem;height:4.5rem;object-fit:cover;border-radius:.5rem">
            @if (! $k && count($urls) > 1)<span style="position:absolute;left:.2rem;top:.2rem;font-size:.65rem;font-weight:700;background:rgb(0 0 0 / .6);color:#fff;border-radius:999px;padding:0 .35rem">{{ count($urls) }}</span>@endif
        </a>
    @endforeach
</div>
