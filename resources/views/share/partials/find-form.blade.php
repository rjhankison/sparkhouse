{{-- The "send Rich a find" form. $code: the piece it's for (null for a fun find). $rooms: offer a room guess. $room: fixed room. --}}
<form method="post" action="{{ $post }}" enctype="multipart/form-data" data-find>
    @csrf
    @if (! empty($code))<input type="hidden" name="code" value="{{ $code }}">@endif
    @if (! empty($room))<input type="hidden" name="room" value="{{ $room }}">@endif
    <div class="hp" aria-hidden="true"><label>Website <input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
    <label>Link to it <input type="url" name="url" inputmode="url" placeholder="https://…" maxlength="2048"></label>
    <label>Or photos (up to 3) <input type="file" name="photos[]" accept="image/*" multiple data-photos></label>
    <div class="previews" data-previews></div>
    @if (! empty($rooms))
        <label>Where might it go? <select name="room">
            <option value="">No idea, Rich can decide</option>
            @foreach ($rooms as $r)<option value="{{ \App\Models\ShareLink::slug($r) }}">{{ $r->name }}</option>@endforeach
        </select></label>
    @endif
    <div class="row">
        <label>Your name <input type="text" name="from_name" maxlength="80" autocomplete="given-name" data-name></label>
        <label>Price $ <input type="number" name="price" min="0" max="100000" inputmode="numeric"></label>
    </div>
    <label>Anything else? <textarea name="note" maxlength="1000" placeholder="{{ $placeholder ?? 'Where it is, size, condition…' }}"></textarea></label>
    <p class="err" data-err hidden></p>
    <button type="submit">Send to Rich</button>
</form>
