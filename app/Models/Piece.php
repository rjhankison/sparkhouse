<?php

namespace App\Models;

use App\Support\Dim;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** A numbered spot on a room plan (GR.1, B2.3): a piece of furniture the room needs. Imported from the design book. */
class Piece extends Model
{
    protected $guarded = [];

    public const STATUSES = ['needed' => 'Needed', 'selected' => 'Selected', 'not_needed' => 'Not needed'];

    protected function casts(): array
    {
        return ['parts' => 'array', 'status_at' => 'datetime', 'selected_photos' => 'array'];
    }

    /** Still to find: not selected, not dropped, not on hold, and not something Rich already has. */
    public function stillNeeded(): bool
    {
        return ($this->status ?? 'needed') === 'needed' && ! $this->onHold() && ! $this->haveIt();
    }

    /** On hold in the design book (the kids pick their own theme), unless Rich already chose one. */
    public function onHold(): bool
    {
        return filled($this->deferred) && ($this->status ?? 'needed') === 'needed';
    }

    /** "Kids choose (theme and decor on hold)" => "Kids choose" */
    public function holdLabel(): ?string
    {
        return $this->onHold() ? trim(Str::before($this->deferred, ' (')) : null;
    }

    /** Detail after the label: "theme and decor on hold". */
    public function holdNote(): ?string
    {
        return $this->onHold() && str_contains($this->deferred, '(') ? trim(Str::between($this->deferred, '(', ')')) : null;
    }

    /**
     * A wishlist item keeps searching while any code it shops for is still needed and not on hold.
     * Items Rich bought stay as they are.
     */
    public static function syncItemActive(WishlistItem $item): void
    {
        $item->loadMissing('pieces');
        if ($item->bought_at !== null || $item->pieces->isEmpty()) {
            return;
        }
        $open = $item->pieces->contains(fn (self $p) => ($p->status ?? 'needed') === 'needed' && blank($p->deferred));
        if ($item->active !== $open) {
            $item->update(['active' => $open]);
        }
    }

    /**
     * Rich's call on this code. A wishlist item stops searching once every code it shops for is
     * selected or not needed, and starts again if one goes back to needed.
     */
    public function setStatus(string $status): void
    {
        if (! array_key_exists($status, self::STATUSES)) {
            return;
        }
        $this->update(['status' => $status, 'status_at' => now()] + ($status === 'selected' ? [] : [
            'selected_listing_id' => null, 'selected_find_id' => null, 'selected_title' => null, 'selected_url' => null,
            'selected_price' => null, 'selected_photos' => null, 'selected_note' => null,
        ]));
        foreach ($this->wishlistItems()->with('pieces')->get() as $item) {
            self::syncItemActive($item);
        }
    }

    public function selectedListing(): BelongsTo
    {
        return $this->belongsTo(Listing::class, 'selected_listing_id');
    }

    public function selectedFind(): BelongsTo
    {
        return $this->belongsTo(Find::class, 'selected_find_id');
    }

    /**
     * Mark the code selected with the piece Rich chose. $chosen may name a listing or a find, and/or
     * give a title, link, price, photos and a note (for something he already owns).
     */
    public function select(array $chosen = []): void
    {
        $this->forceFill([
            'selected_listing_id' => $chosen['listing_id'] ?? null,
            'selected_find_id' => $chosen['find_id'] ?? null,
            'selected_title' => $chosen['title'] ?? null,
            'selected_url' => $chosen['url'] ?? null,
            'selected_price' => $chosen['price'] ?? null,
            'selected_photos' => array_values(array_filter((array) ($chosen['photos'] ?? []))) ?: null,
            'selected_note' => $chosen['note'] ?? null,
        ])->save();
        $this->setStatus('selected');
    }

    /**
     * What was chosen, for the "Furniture selected" list: what Rich typed wins, then the listing or find.
     *
     * @return array{title:string, url:?string, price:?int, photos:array<string>, note:?string, size:?string, from:?string}|null
     */
    public function selection(): ?array
    {
        if ($this->status !== 'selected') {
            return null;
        }
        $l = $this->selectedListing;
        $f = $this->selectedFind;
        $disk = Storage::disk('public');
        $own = collect($this->selected_photos ?? [])->map(fn ($p) => str_starts_with($p, 'http') || str_starts_with($p, '/') ? $p : $disk->url($p));
        $photos = $own->merge($l?->gallery() ?? [])->merge($f?->photoUrls() ?? [])->unique()->values()->all();

        return [
            'title' => $this->selected_title ?: ($l?->title ?? ($f ? Str::limit($f->note ?: $f->fromLabel().'\'s find', 80) : $this->name)),
            'url' => $this->selected_url ?: ($l?->url ?? $f?->url),
            'price' => $this->selected_price ?? $l?->price ?? $f?->price,
            'photos' => $photos,
            'note' => $this->selected_note,
            'size' => $l?->dimensionsLabel(),
            'from' => $l ? ($l->source === 'friend' ? 'Family find' : Str::headline($l->source ?: 'craigslist')) : ($f ? $f->fromLabel().'\'s find' : null),
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function wishlistItems(): BelongsToMany
    {
        return $this->belongsToMany(WishlistItem::class)->withPivot('from_design');
    }

    /** Examples for this code, whether or not a wishlist item holds them. */
    public function examples(): HasMany
    {
        return $this->hasMany(WishlistExample::class)->orderBy('id');
    }

    /** GR.2 before GR.10. */
    public static function sortKey(string $code): string
    {
        return preg_replace_callback('/\d+/', fn ($m) => str_pad($m[0], 3, '0', STR_PAD_LEFT), $code);
    }

    public function scopeInPlanOrder(Builder $q): Builder
    {
        return $q->orderBy('sort');
    }

    /** Anchor on the room page: GR.1 => code-gr-1 */
    public static function anchor(string $code): string
    {
        return 'code-'.strtolower(str_replace('.', '-', $code));
    }

    /** "GR.1 L sectional" */
    public function label(): string
    {
        return $this->code.' '.$this->name;
    }

    /** For a code nothing on the wishlist shops for: Rich already has one, or it's optional. */
    public function haveIt(): bool
    {
        if ($this->wishlistItems()->exists()) {
            return false; // something on the wishlist is shopping for it
        }

        return (bool) preg_match("/\\bRich's\\b|\\(existing\\)/i", $this->name.' '.$this->note);
    }

    /** Size in feet and inches: the design book's own wording, else the footprint. */
    public function sizeLabel(): ?string
    {
        if (filled($this->size)) {
            return Dim::rewrite($this->size);
        }

        return $this->width_in && $this->depth_in ? Dim::size($this->width_in, $this->depth_in) : null;
    }
}
