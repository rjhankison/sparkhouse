<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

class Room extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['ideas' => 'array', 'palette' => 'array', 'materials' => 'array', 'style_images' => 'array', 'photos' => 'array', 'design_keys' => 'array', 'layouts' => 'array', 'is_guess' => 'boolean', 'reviewed' => 'boolean'];
    }

    public function sizeLabel(): ?string
    {
        if (! $this->width_in || ! $this->length_in) {
            return null;
        }
        $f = fn (int $in) => intdiv($in, 12)."'".($in % 12 ? ($in % 12).'"' : '');

        return $f($this->width_in).' x '.$f($this->length_in);
    }

    public function wishlistItems(): HasMany
    {
        return $this->hasMany(WishlistItem::class);
    }

    /** What the room needs, in plan order (GR.1, GR.2...). */
    public function pieces(): HasMany
    {
        return $this->hasMany(Piece::class)->orderBy('sort');
    }

    /**
     * Photos of the room itself for its gallery: the listing photos (unconfirmed bedrooms say so),
     * else the design book's room card. [{url, caption}]
     */
    public function galleryPhotos(): array
    {
        $disk = Storage::disk('public');
        $photos = collect($this->photos ?? [])->filter(fn ($p) => ! empty($p['path']))
            ->map(fn ($p) => ['url' => $disk->url($p['path']), 'caption' => ($p['caption'] ?? $this->name).(! empty($p['unconfirmed']) ? ' (may be this room)' : ''), 'listing' => true]);
        if ($photos->isEmpty()) {
            $card = collect($this->style_images ?? [])->first(fn ($p) => ! str_contains($p, '-plan.'));
            if ($card) {
                $photos->push(['url' => $disk->url($card), 'caption' => $this->name.': design idea (no listing photo of this room)', 'listing' => false]);
            }
        }

        return $photos->values()->all();
    }

    /** @return array{needed:int, total:int} pieces still to find, of all the numbered pieces */
    public function pieceCounts(): array
    {
        $pieces = $this->relationLoaded('pieces') ? $this->pieces : $this->pieces()->get();

        return ['needed' => $pieces->filter->stillNeeded()->count(), 'total' => $pieces->count()];
    }
}
