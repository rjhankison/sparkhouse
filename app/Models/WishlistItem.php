<?php

namespace App\Models;

use App\Services\Craigslist;
use App\Services\DesignImporter;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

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

    /** Item codes from the design book (GR.1, B2.1, LA.1...), as Rich numbers things. */
    public function codes(): array
    {
        return self::codeMap()[$this->slug] ?? [];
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

    private static ?array $codes = null;

    /** @return array<string, array<string>> slug => codes */
    public static function codeMap(): array
    {
        if (self::$codes !== null && ! app()->runningUnitTests()) {
            return self::$codes;
        }
        $d = DesignImporter::design() ?? [];
        $map = [];
        foreach (array_merge(collect($d['rooms'] ?? [])->flatMap(fn ($r) => array_merge($r['items'] ?? [], $r['extras'] ?? []))->all(), [$d['entry'] ?? []]) as $i) {
            if (! empty($i['wishlist_id']) && ! empty($i['code'])) {
                $map[$i['wishlist_id']][] = $i['code'];
            }
        }
        $sort = fn ($c) => preg_replace_callback('/\d+/', fn ($m) => str_pad($m[0], 3, '0', STR_PAD_LEFT), $c);

        return self::$codes = array_map(fn ($c) => collect($c)->unique()->sortBy($sort)->values()->all(), $map);
    }

    /**
     * Pinterest picks from the design book for this item.
     *
     * @return array<int, array{key:string, src:string, image_url:string, source_url:?string, why:?string, code:?string}>
     */
    public function picks(): array
    {
        $d = DesignImporter::design() ?? [];
        $disk = Storage::disk('public');

        return collect($d['rooms'] ?? [])->flatMap(fn ($r) => array_merge($r['items'] ?? [], $r['extras'] ?? []))
            ->filter(fn ($i) => ($i['wishlist_id'] ?? null) === $this->slug)
            ->flatMap(fn ($i) => collect($i['examples'] ?? [])->map(fn ($p) => $p + ['code' => $i['code'] ?? null]))
            ->filter(fn ($p) => ! empty($p['image_url']))
            ->unique('image_url')
            ->map(function ($p) use ($disk) {
                $path = DesignImporter::pickPath($p['image_url']);

                return ['key' => md5($p['image_url']), 'src' => $disk->exists($path) ? $disk->url($path) : $p['image_url'],
                    'image_url' => $p['image_url'], 'source_url' => $p['source_url'] ?? null, 'why' => $p['why'] ?? null, 'code' => $p['code']];
            })->values()->all();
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
