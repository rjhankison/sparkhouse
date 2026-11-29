<?php

namespace App\Http\Controllers;

use App\Filament\Resources\Finds\FindResource;
use App\Models\Find;
use App\Models\Piece;
use App\Models\Room;
use App\Models\ShareLink;
use App\Services\HousePhotos;
use App\Services\Ntfy;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Shared pages (no login): a house overview (address, move-in window, listing photos, rooms) linking
 * to each room, or one room. Each room shows what it needs by code, sizes and the looks Rich kept.
 * Nothing else from the app: no notes, matches, sellers or budgets (unless the link shows budgets).
 */
class ShareController extends Controller
{
    private function link(string $token): ShareLink
    {
        $link = ShareLink::where('token', $token)->where('active', true)->with('room')->first();
        abort_unless($link && ($link->isHouse() || $link->room), 404);

        return $link;
    }

    public function show(string $token)
    {
        $link = $this->link($token);
        $link->forceFill(['last_used_at' => now()])->saveQuietly();
        if (! $link->isHouse()) {
            return $this->roomPage($link, $link->room);
        }
        $rooms = $link->rooms()->load(['pieces.examples' => fn ($q) => $q->where('status', 'kept')]);
        $plan = Storage::disk('public')->exists('house/plan-page2.png') ? Storage::disk('public')->url('house/plan-page2.png') : null;

        $photos = collect(HousePhotos::stored())->map(fn ($p) => ['url' => Storage::disk('public')->url($p['path']), 'caption' => $p['caption']])->all();

        return $this->private(response()->view('share.house', ['link' => $link, 'rooms' => $rooms, 'plan' => $plan, 'photos' => $photos]));
    }

    public function room(string $token, string $slug)
    {
        $link = $this->link($token);
        $room = $link->rooms()->first(fn ($r) => ShareLink::slug($r) === $slug);
        abort_unless($room, 404);
        $link->forceFill(['last_used_at' => now()])->saveQuietly();

        return $this->roomPage($link, $room);
    }

    private function roomPage(ShareLink $link, Room $room)
    {
        $pieces = $room->pieces()->with(['examples' => fn ($q) => $q->where('status', 'kept')])->get();

        $photos = $room->galleryPhotos();

        return $this->private(response()->view('share.room', ['link' => $link, 'room' => $room, 'pieces' => $pieces, 'photos' => $photos]));
    }

    private function private($response)
    {
        return $response->header('X-Robots-Tag', 'noindex, nofollow')->header('Referrer-Policy', 'no-referrer');
    }

    public function store(Request $request, string $token)
    {
        $link = $this->link($token);
        if (filled($request->input('website'))) { // honeypot: people never see this field
            return $this->done($request, $link);
        }
        $rooms = $link->rooms();
        $codes = Piece::whereIn('room_id', $rooms->pluck('id'))->pluck('code')->all();
        $data = $request->validate([
            'code' => ['nullable', 'string', 'in:'.implode(',', $codes)], // none: a fun find, not for any piece
            'room' => ['nullable', 'string', 'in:'.$rooms->map(fn ($r) => ShareLink::slug($r))->implode(',')],
            'from_name' => ['nullable', 'string', 'max:80'],
            'url' => ['nullable', 'url:http,https', 'max:2048'],
            'note' => ['nullable', 'string', 'max:1000'],
            'price' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'photos' => ['nullable', 'array', 'max:3'],
            'photos.*' => ['image', 'mimes:jpg,jpeg,png,webp,heic,heif', 'max:10240'],
        ], ['code.in' => 'Pick one of the numbered pieces.', 'photos.max' => 'Up to 3 photos.', 'photos.*.max' => 'Each photo can be up to 10 MB.']);
        if (blank($data['url'] ?? null) && ! $request->hasFile('photos')) {
            throw ValidationException::withMessages(['url' => 'Add a link or at least one photo.']);
        }

        $piece = filled($data['code'] ?? null) ? Piece::where('code', $data['code'])->first() : null;
        $room = $piece?->room ?? $rooms->first(fn ($r) => filled($data['room'] ?? null) && ShareLink::slug($r) === $data['room']);
        $paths = collect($request->file('photos', []))->map(fn ($f) => $f->storeAs('finds/'.now()->format('Ym'), Str::random(20).'.'.($f->guessExtension() ?: 'jpg'), 'public'))->all();
        $find = Find::create([
            'share_link_id' => $link->id, 'room_id' => $room?->id, 'piece_id' => $piece?->id, 'code' => $piece?->code,
            'from_name' => $data['from_name'] ?? null, 'url' => $data['url'] ?? null, 'note' => $data['note'] ?? null,
            'price' => $data['price'] ?? null, 'photos' => $paths ?: null,
            'ip_hash' => hash('sha256', $request->ip().config('app.key')),
        ]);
        $this->notify($find);

        return $this->done($request, $link, $room);
    }

    private function done(Request $request, ShareLink $link, ?Room $room = null)
    {
        return $request->expectsJson()
            ? response()->json(['ok' => true])
            : redirect(($room ? $link->roomPath($room) : '/share/'.$link->token).'?sent=1#sent');
    }

    private function notify(Find $find): void
    {
        try {
            $find->loadMissing('piece', 'room', 'shareLink');
            $review = rtrim(config('sparkhouse.public_url'), '/').FindResource::getUrl('index', isAbsolute: false);
            app(Ntfy::class)->send(
                $find->piece
                    ? $find->fromLabel().' found something: '.trim($find->code.' '.$find->piece->name)
                    : $find->fromLabel().' sent a fun find'.($find->room ? ' (maybe for the '.$find->room->name.')' : ''),
                collect([$find->price !== null ? '$'.$find->price : null, Str::limit((string) $find->note, 140), $find->url])->filter()->implode(' · ') ?: 'Tap to see it.',
                click: $review, tags: 'gift', priority: 'high', attach: $find->photoUrls(true)[0] ?? null,
            );
        } catch (\Throwable $e) {
            Log::warning('ntfy for a find failed', ['find' => $find->id, 'error' => $e->getMessage()]);
        }
    }
}
