<?php

namespace App\Models;

use App\Services\Craigslist;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WishlistItem extends Model
{
    protected $guarded = [];

    /**
     * Each person sees only their own items: Rich's have no user, a friend's carry theirs.
     * Commands and the scheduler (nobody signed in) see everything.
     */
    protected static function booted(): void
    {
        static::addGlobalScope('shopper', function (Builder $q) {
            if ($u = User::viewer()) {
                $u->isOwner() ? $q->whereNull($q->qualifyColumn('user_id')) : $q->where($q->qualifyColumn('user_id'), $u->id);
            }
        });
        static::creating(function (self $item) {
            if ($item->user_id === null && ($u = User::viewer()) && ! $u->isOwner()) {
                $item->user_id = $u->id;
            }
            // Friends' slugs never collide with Rich's (his slugs tie items to his floor plan).
            if ($item->user_id !== null) {
                $base = Str::slug($item->kind ?: $item->name ?: 'item').'-u'.$item->user_id;
                $slug = $base;
                for ($n = 2; static::withoutGlobalScopes()->where('slug', $slug)->exists(); $n++) {
                    $slug = $base.'-'.$n;
                }
                $item->slug = $slug;
            }
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Rich's item (no user), as opposed to a friend's. */
    public function isOwners(): bool
    {
        return $this->user_id === null;
    }

    /** Whether tall-friendly scoring applies: always for Rich (6'5"), for a friend if they asked for it. */
    public function wantsTall(): bool
    {
        return $this->isOwners() || (bool) $this->user?->tall;
    }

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
        $styled = rawurlencode($tech || $hardware || ! $this->isOwners() ? $q : "industrial {$q}");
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
            'Pinterest' => 'https://www.pinterest.com/search/pins/?q='.rawurlencode($this->isOwners() ? "warm industrial {$q}" : $q),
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
            'Facebook Marketplace' => 'https://www.facebook.com/marketplace/'.($this->isOwners() ? 'madison/' : '')."search?query={$q}&maxPrice={$cap}&daysSinceListed=7&sortBy=creation_time_descend",
            'OfferUp' => "https://offerup.com/search?q={$q}&price_max={$cap}",
            'Craigslist free' => app(Craigslist::class)->searchUrl('zip', $this->queries[0] ?? $this->name, area: $this->user?->searchArea()),
        ];
    }

    public function markBought(): void
    {
        $this->update(['active' => false, 'bought_at' => now()]);
    }
}
