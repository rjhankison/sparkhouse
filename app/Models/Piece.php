<?php

namespace App\Models;

use App\Support\Dim;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A numbered spot on a room plan (GR.1, B2.3): a piece of furniture the room needs. Imported from the design book. */
class Piece extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['parts' => 'array'];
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
