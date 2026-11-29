<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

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
}
