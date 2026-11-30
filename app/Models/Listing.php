<?php

namespace App\Models;

use App\Support\Dim;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Listing extends Model
{
    protected $guarded = [];

    public const STATUSES = [
        'new' => 'New',
        'interested' => 'Interested',
        'later' => 'Later (need info)',
        'dismissed' => 'Dismissed',
        'bought' => 'Bought',
        'sold' => 'Sold / gone',
        'rejected' => 'Filtered out',
    ];

    /** People see matches for their own wishlist only (see WishlistItem). */
    protected static function booted(): void
    {
        // Whose it is (0 = Rich): one row per Craigslist post per person.
        static::saving(function (Listing $l) {
            if ($l->isDirty('wishlist_item_id') || ! $l->exists) {
                $l->shopper_id = (int) ($l->wishlist_item_id ? WishlistItem::withoutGlobalScopes()->whereKey($l->wishlist_item_id)->value('user_id') : 0);
            }
        });
        static::addGlobalScope('shopper', function (Builder $q) {
            if ($u = User::viewer()) {
                $q->where(fn (Builder $w) => $w->whereIn($q->qualifyColumn('wishlist_item_id'), WishlistItem::query()->select('id'))
                    ->when($u->isOwner(), fn (Builder $w) => $w->orWhereNull($q->qualifyColumn('wishlist_item_id'))));
            }
        });
    }

    protected function casts(): array
    {
        return [
            'reasons' => 'array',
            'fit' => 'array',
            'images' => 'array',
            'details' => 'array',
            'upgrades' => 'array',
            'decided_at' => 'datetime',
            'contacted_at' => 'datetime',
            'notified_at' => 'datetime',
            'first_seen_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }

    public function wishlistItem(): BelongsTo
    {
        return $this->belongsTo(WishlistItem::class);
    }

    public function feedback(): HasMany
    {
        return $this->hasMany(ListingFeedback::class);
    }

    public function chats(): HasMany
    {
        return $this->hasMany(ListingChat::class)->orderBy('id');
    }

    /** Craigslist detail fields shown on cards, in this order, with friendlier names. */
    public const DETAIL_LABELS = [
        'condition' => 'Condition',
        'make / manufacturer' => 'Make',
        'model name / number' => 'Model',
        'size / dimensions' => 'Size',
        'color' => 'Color',
        'material' => 'Material',
        'year manufactured' => 'Year',
    ];

    /**
     * The listing's details worth showing: ['Condition' => 'New', 'Make' => 'Harriet Bee', ...].
     *
     * @return array<string, string>
     */
    public function detailList(): array
    {
        $d = $this->details ?? [];
        $out = [];
        foreach (self::DETAIL_LABELS as $key => $label) {
            if (! empty($d[$key])) {
                $out[$label] = $key === 'condition' ? ucfirst($d[$key]) : $d[$key];
            }
        }

        return $out;
    }

    /** "condition: new. make / manufacturer: harriet bee." for the scorer's text search. */
    public static function detailsText(?array $details): string
    {
        // Condition is scored on its own, so "like new" isn't counted twice as a quality word.
        return collect($details ?? [])->except('condition')->map(fn ($v, $k) => "{$k}: {$v}.")->implode(' ');
    }

    /** @return array<string> every photo, main photo first */
    public function gallery(): array
    {
        return array_values(array_unique(array_filter([$this->image_url, ...($this->images ?? [])])));
    }

    /** "84 x 36"" stored in inches, shown as 7' x 3'. */
    public function dimensionsLabel(): ?string
    {
        return $this->dimensions ? preg_replace_callback('/\d+(?:\.\d+)?/', fn ($m) => Dim::ft((int) round((float) $m[0])), rtrim($this->dimensions, '"')) : null;
    }

    public function priceLabel(): string
    {
        return match (true) {
            $this->price === null => '?',
            $this->price === 0 => 'Free',
            default => '$'.number_format($this->price),
        };
    }
}
