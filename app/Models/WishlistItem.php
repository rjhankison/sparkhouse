<?php

namespace App\Models;

use App\Services\Craigslist;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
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
            'avoid' => 'array',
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

    /** The numbered spots on the plans this item shops for (GR.1, GR.5 + GR.12). */
    public function pieces(): BelongsToMany
    {
        return $this->belongsToMany(Piece::class)->withPivot('from_design');
    }

    /** Item codes from the design book (GR.1, B2.1, LA.1...), as Rich numbers things. */
    public function codes(): array
    {
        return $this->pieces->sortBy('sort')->pluck('code')->values()->all();
    }

    public function codeLabel(): ?string
    {
        return $this->codes() ? implode(', ', $this->codes()) : null;
    }

    /** "GR.1 L sectional" */
    public function label(): string
    {
        return trim(($this->codeLabel() ?? '').' '.$this->name);
    }

    /** Rooms this item is for, as the plan labels them, from its codes (else its own room). */
    public function planRooms(): array
    {
        $rooms = $this->pieces->loadMissing('room')->sortBy('sort')->pluck('room.name')->filter()->unique()->values()->all();

        return $rooms ?: array_filter([$this->room?->name]);
    }

    public function examples(): HasMany
    {
        return $this->hasMany(WishlistExample::class)->latest();
    }

    /** Store searches for ideas (not polled; most stores block automated reading). */
    public function retailLinks(): array
    {
        $q = $this->queries[0] ?? $this->name;
        $tech = in_array($this->slug, ['projector', 'speakers', 'projector-mount', 'hdmi-run', 'hdmi-switch'], true);
        $hardware = in_array($this->slug, ['basement-flooring', 'gym-rack', 'gym-mirror', 'projector-mount'], true);
        // Furniture searches lean toward the house style.
        $styled = rawurlencode($tech || $hardware ? $q : "industrial {$q}");
        $plain = rawurlencode($q);
        $all = [
            'Amazon' => "https://www.amazon.com/s?k={$styled}",
            'Target' => "https://www.target.com/s?searchTerm={$styled}",
            'Wayfair' => "https://www.wayfair.com/keyword.php?keyword={$styled}",
            'IKEA' => "https://www.ikea.com/us/en/search/?q={$plain}",
            'Ashley' => "https://www.ashleyfurniture.com/search/?q={$plain}",
            'Home Depot' => "https://www.homedepot.com/s/{$styled}",
            'Best Buy' => "https://www.bestbuy.com/site/searchpage.jsp?st={$plain}",
            'Etsy' => "https://www.etsy.com/search?q={$styled}",
            'Pinterest' => 'https://www.pinterest.com/search/pins/?q='.rawurlencode("warm industrial {$q}"),
        ];
        $keep = match (true) {
            $tech => ['Best Buy', 'Amazon', 'Target'],
            $hardware => ['Home Depot', 'Amazon', 'Target', 'Pinterest'],
            default => ['Pinterest', 'Etsy', 'Wayfair', 'IKEA', 'Ashley', 'Amazon', 'Target', 'Home Depot'],
        };

        return collect($keep)->mapWithKeys(fn ($k) => [$k => $all[$k]])->all();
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
            'Craigslist free' => app(Craigslist::class)->searchUrl('zip', $this->queries[0] ?? $this->name),
        ];
    }

    public function markBought(): void
    {
        $this->update(['active' => false, 'bought_at' => now()]);
    }
}
