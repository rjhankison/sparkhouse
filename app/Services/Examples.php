<?php

namespace App\Services;

use App\Models\Listing;
use App\Models\WishlistExample;
use App\Models\WishlistItem;
use App\Support\Dim;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

/**
 * "Use as example": a store product or a match Rich likes becomes the reference look for a
 * wishlist item. Its colors, materials and style words, and its size, nudge thrift matches.
 */
class Examples
{
    /** Store names, for the label. */
    public const STORES = ['amazon' => 'Amazon', 'homedepot' => 'Home Depot', 'bestbuy' => 'Best Buy', 'ashleyfurniture' => 'Ashley',
        'ikea' => 'IKEA', 'wayfair' => 'Wayfair', 'target' => 'Target', 'walmart' => 'Walmart', 'westelm' => 'West Elm',
        'crateandbarrel' => 'Crate & Barrel', 'potterybarn' => 'Pottery Barn', 'article' => 'Article', 'etsy' => 'Etsy', 'pinterest' => 'Pinterest', 'pin.it' => 'Pinterest', 'craigslist' => 'Craigslist'];

    /** Words that describe a look and are worth matching (not brands). */
    public static function lookWords(string $text): array
    {
        $text = mb_strtolower($text);
        $vocab = array_merge(PreferenceLearner::VOCAB, ListingScorer::styleWords()['positive']);
        $brands = ['ikea', 'ashley', 'wayfair', 'target', 'walmart'];
        $found = array_filter(array_unique($vocab), fn ($w) => ! in_array($w, $brands, true)
            && preg_match('/(?<![a-z])'.preg_quote($w, '/').'(?![a-z])/', $text));

        return array_values($found);
    }

    /** A Pinterest pick from the design book, chosen as the look for this item. */
    public function fromPick(WishlistItem $item, array $pick): WishlistExample
    {
        $why = (string) ($pick['why'] ?? '');

        return $item->examples()->updateOrCreate(['image_url' => $pick['image_url']], [
            'source' => 'pick', 'url' => $pick['source_url'] ?? null, 'store' => 'Pinterest',
            'title' => Str::limit($why ?: 'Pinterest pick', 250, ''),
            'words' => self::lookWords($why), 'notes' => $pick['code'] ?? null,
        ]);
    }

    public function fromListing(Listing $l, ?string $notes = null): WishlistExample
    {
        $text = $l->title.' '.$l->body.' '.$l->dimensions;
        $size = RoomFit::measure($text);

        return $l->wishlistItem->examples()->updateOrCreate(['listing_id' => $l->id], [
            'source' => 'match', 'url' => $l->url, 'store' => 'Craigslist', 'title' => Str::limit($l->title, 250, ''),
            'image_url' => $l->image_url, 'price' => $l->price,
            'width_in' => $size['w'], 'depth_in' => $size['d'], 'height_in' => $size['h'],
            'words' => self::lookWords($text), 'notes' => $notes,
        ]);
    }

    /**
     * Reads what a product page shares publicly (Open Graph tags and schema.org Product data).
     * Many stores block this; then only the store name and URL come back and Rich fills the rest.
     *
     * @return array{url:string, store:?string, title:?string, image_url:?string, price:?int, description:?string, width_in:?int, depth_in:?int, height_in:?int, blocked:bool}
     */
    public function read(string $url): array
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $out = ['url' => $url, 'store' => $this->store($host), 'title' => null, 'image_url' => null, 'price' => null,
            'description' => null, 'width_in' => null, 'depth_in' => null, 'height_in' => null, 'blocked' => true];
        try {
            $res = Http::withHeaders([
                'User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_0) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/17.0 Safari/605.1.15',
                'Accept-Language' => 'en-US,en;q=0.9', 'Accept' => 'text/html,application/xhtml+xml',
            ])->timeout(12)->get($url);
            if (! $res->successful()) {
                return $out;
            }
            $out = array_merge($out, $this->parse($res->body()));
        } catch (Throwable) {
            return $out;
        }

        return $out;
    }

    /** @return array<string, mixed> */
    public function parse(string $html): array
    {
        $meta = function (string $prop) use ($html): ?string {
            $p = preg_quote($prop, '/');
            if (preg_match('/<meta[^>]+(?:property|name)=["\']'.$p.'["\'][^>]*content=["\']([^"\']*)["\']/i', $html, $m)
                || preg_match('/<meta[^>]+content=["\']([^"\']*)["\'][^>]*(?:property|name)=["\']'.$p.'["\']/i', $html, $m)) {
                return html_entity_decode(trim($m[1]), ENT_QUOTES | ENT_HTML5) ?: null;
            }

            return null;
        };
        $product = $this->jsonLdProduct($html);
        $title = $product['name'] ?? $meta('og:title') ?? (preg_match('/<title>([^<]+)<\/title>/i', $html, $m) ? html_entity_decode(trim($m[1])) : null);
        $image = $product['image'] ?? null;
        $image = is_array($image) ? ($image['url'] ?? $image[0] ?? null) : $image;
        $image = is_array($image) ? ($image['url'] ?? null) : $image;
        $offer = $product['offers'] ?? [];
        $offer = isset($offer[0]) ? $offer[0] : $offer;
        $price = $offer['price'] ?? $offer['lowPrice'] ?? $meta('product:price:amount') ?? $meta('og:price:amount');
        $desc = $product['description'] ?? $meta('og:description') ?? $meta('description');

        // Sizes from structured data, else from the text.
        $props = collect($product['additionalProperty'] ?? [])->mapWithKeys(fn ($p) => [mb_strtolower($p['name'] ?? '') => $p['value'] ?? null]);
        $num = fn ($v) => is_array($v) ? ($v['value'] ?? null) : $v;
        $dimText = collect([
            ($w = $num($product['width'] ?? $props->first(fn ($v, $k) => str_contains($k, 'width')))) ? "{$w}\" W" : null,
            ($d = $num($product['depth'] ?? $props->first(fn ($v, $k) => str_contains($k, 'depth')))) ? "{$d}\" D" : null,
            ($h = $num($product['height'] ?? $props->first(fn ($v, $k) => str_contains($k, 'height')))) ? "{$h}\" H" : null,
        ])->filter()->implode(' x ');
        $size = RoomFit::measure(trim($dimText.' '.$title.' '.$desc));

        $blocked = ! $title || preg_match('/robot|captcha|access denied|are you a human|page not found/i', (string) $title);

        return array_filter([
            'title' => $blocked ? null : Str::limit($title, 250, ''),
            'image_url' => $blocked ? null : $image ?? $meta('og:image'),
            'price' => $blocked || ! is_numeric(str_replace([',', '$'], '', (string) $price)) ? null : (int) round((float) str_replace([',', '$'], '', (string) $price)),
            'description' => $blocked ? null : Str::limit((string) $desc, 1000, ''),
            'width_in' => $blocked ? null : $size['w'], 'depth_in' => $blocked ? null : $size['d'], 'height_in' => $blocked ? null : $size['h'],
        ], fn ($v) => $v !== null && $v !== '') + ['blocked' => (bool) $blocked];
    }

    private function jsonLdProduct(string $html): array
    {
        preg_match_all('/<script[^>]+application\/ld\+json[^>]*>(.*?)<\/script>/is', $html, $m);
        foreach ($m[1] as $json) {
            $data = json_decode(html_entity_decode(trim($json)), true);
            $nodes = isset($data['@graph']) ? $data['@graph'] : (array_is_list((array) $data) ? (array) $data : [$data]);
            foreach ($nodes as $n) {
                $type = (array) ($n['@type'] ?? []);
                if (in_array('Product', $type, true)) {
                    return $n;
                }
            }
        }

        return [];
    }

    private function store(string $host): ?string
    {
        foreach (self::STORES as $key => $name) {
            if (str_contains($host, $key)) {
                return $name;
            }
        }

        return $host ? Str::of($host)->after('www.')->before('.')->headline()->toString() : null;
    }

    /**
     * Score nudge for a match that looks like Rich's examples for this item.
     *
     * @return array{0:int, 1:array<string>}
     */
    public static function apply(string $text, WishlistItem $item, ?int $long): array
    {
        $examples = $item->relationLoaded('examples') ? $item->examples : $item->examples()->get();
        if ($examples->isEmpty()) {
            return [0, []];
        }
        $words = $examples->flatMap(fn ($e) => $e->words ?? [])->unique()->values();
        $has = fn ($w) => (bool) preg_match('/(?<![a-z])'.preg_quote($w, '/').'(?![a-z])/', $text);
        $shared = $words->filter($has)->values();
        $s = min($shared->count(), 3);
        $why = $shared->isNotEmpty() ? ['like your example: '.$shared->take(3)->implode(', ')] : [];
        if ($long && ($ref = $examples->pluck('width_in')->filter()->first()) && abs($long - $ref) <= max(4, $ref * 0.15)) {
            $s++;
            $why[] = 'about the size of your example, '.Dim::ft($ref);
        }

        return [$s, $why];
    }
}
