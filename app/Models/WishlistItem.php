<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WishlistItem extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'queries' => 'array',
            'must_any' => 'array',
            'exclude' => 'array',
            'boost' => 'array',
            'craigslist_categories' => 'array',
            'is_guess' => 'boolean',
            'active' => 'boolean',
            'quality_matters' => 'boolean',
            'bought_at' => 'datetime',
        ];
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function listings(): HasMany
    {
        return $this->hasMany(Listing::class);
    }

    /** Craigslist categories to search: furniture by default, sporting goods for gym gear. */
    public function categories(): array
    {
        return $this->craigslist_categories ?: ['fua'];
    }

    /** One-tap searches on sites that can't be polled automatically. */
    public function handSearchLinks(): array
    {
        $q = rawurlencode($this->queries[0] ?? $this->name);
        $cap = $this->max_price ?? '';

        return [
            'Facebook Marketplace' => "https://www.facebook.com/marketplace/madison/search?query={$q}&maxPrice={$cap}&daysSinceListed=7&sortBy=creation_time_descend",
            'OfferUp' => "https://offerup.com/search?q={$q}&price_max={$cap}",
            'Craigslist free' => app(\App\Services\Craigslist::class)->searchUrl('zip', $this->queries[0] ?? $this->name),
        ];
    }

    public function markBought(): void
    {
        $this->update(['active' => false, 'bought_at' => now()]);
    }
}
