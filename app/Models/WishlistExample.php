<?php

namespace App\Models;

use App\Support\Dim;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WishlistExample extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['words' => 'array'];
    }

    public function wishlistItem(): BelongsTo
    {
        return $this->belongsTo(WishlistItem::class);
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
}
