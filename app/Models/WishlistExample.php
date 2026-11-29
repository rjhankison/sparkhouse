<?php

namespace App\Models;

use App\Services\DesignImporter;
use App\Support\Dim;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * An example of the look Rich wants for a code on the plan (GR.1): a Pinterest pin from the design
 * book, a store product, or a match he liked. It sits on a wishlist item when one is shopping for
 * that code, and always on the code itself. Not something to buy.
 */
class WishlistExample extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['words' => 'array', 'images' => 'array'];
    }

    protected static function booted(): void
    {
        // An example added on a wishlist item lands on that item's first code.
        static::saving(function (self $e) {
            if (! $e->piece_id && $e->code) {
                $e->piece_id = Piece::where('code', $e->code)->value('id');
            }
            if (! $e->piece_id && $e->wishlist_item_id) {
                $e->piece_id = $e->wishlistItem?->pieces()->orderBy('sort')->value('pieces.id');
            }
            if ($e->piece_id && ! $e->code) {
                $e->code = Piece::whereKey($e->piece_id)->value('code');
            }
        });
    }

    public const STATUSES = ['suggested' => 'To review', 'kept' => 'Kept', 'skipped' => 'Skipped'];

    public function wishlistItem(): BelongsTo
    {
        return $this->belongsTo(WishlistItem::class);
    }

    public function piece(): BelongsTo
    {
        return $this->belongsTo(Piece::class);
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    public function sizeLabel(): ?string
    {
        $d = array_filter([$this->width_in, $this->depth_in, $this->height_in]);

        return $d ? Dim::size(...$d) : null;
    }

    /** Photo URLs for the gallery, saved copies first so they show even if the pin goes away. */
    public function gallery(): array
    {
        $disk = Storage::disk('public');

        return collect([$this->image_url, ...($this->images ?? [])])->filter()->unique()
            ->map(fn ($u) => $disk->exists($p = DesignImporter::pickPath($u)) ? $disk->url($p) : $u)
            ->values()->all();
    }

    /** Short caption for the gallery. */
    public function caption(): string
    {
        return trim(($this->code ? $this->code.' · ' : '').$this->title.($this->store ? ' · '.$this->store : ''));
    }
}
