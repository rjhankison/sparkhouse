<?php

namespace App\Services;

use App\Models\Listing;
use App\Models\WishlistItem;
use Illuminate\Support\Str;

/**
 * A listing Rich found himself (Facebook Marketplace, OfferUp, an estate sale, anywhere) and pasted
 * in. It gets the same scoring, size fit, room idea and upgrade ideas as a Craigslist match.
 */
class LinkedListing
{
    /** Sites whose pages aren't read automatically; Rich types the details. */
    public const NOT_READ = ['facebook.com', 'fb.com', 'offerup.com'];

    public function __construct(private ListingScorer $scorer, private RoomSuggester $suggester, private Examples $reader) {}

    public static function source(string $url): string
    {
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));

        return match (true) {
            str_contains($host, 'facebook') || str_contains($host, 'fb.com') => 'facebook',
            str_contains($host, 'offerup') => 'offerup',
            str_contains($host, 'craigslist') => 'craigslist-link',
            default => Str::of($host)->after('www.')->before('.')->slug()->toString() ?: 'link',
        };
    }

    /**
     * @param  array{url:string, wishlist_item_id?:?int, title?:?string, price?:?int, details?:?string, image_url?:?string, location?:?string}  $in
     * @return array{listing:?Listing, read:bool, error:?string}
     */
    public function add(array $in): array
    {
        $url = trim($in['url']);
        $read = false;
        $page = [];
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        $cl = [];
        if (str_contains($host, 'craigslist.org')) {
            try {
                $cl = app(Craigslist::class)->fetchPosting($url);
            } catch (\Throwable) {
            }
        }
        if (! collect(self::NOT_READ)->contains(fn ($h) => str_ends_with($host, $h))) {
            $page = $this->reader->read($url);
            $read = ! $page['blocked'];
        }
        $title = trim((string) ($in['title'] ?? '')) ?: ($page['title'] ?? null);
        if (! $title) {
            return ['listing' => null, 'read' => $read, 'error' => 'Type a title for it; that page can\'t be read automatically.'];
        }
        $L = [
            'title' => $title,
            'body' => trim(($in['details'] ?? '').' '.($cl['body'] ?? $page['description'] ?? '')),
            'price' => $in['price'] ?? $page['price'] ?? null,
            'location' => $in['location'] ?? null,
            'url' => $url,
            'details' => $cl['details'] ?? [],
        ];
        $image = $in['image_url'] ?? $cl['image'] ?? $page['image_url'] ?? null;
        $images = $cl['images'] ?? ($image ? [$image] : null);

        $item = ! empty($in['wishlist_item_id']) ? WishlistItem::find($in['wishlist_item_id']) : $this->bestItem($L);
        if (! $item) {
            return ['listing' => null, 'read' => $read, 'error' => 'Pick which wishlist item it\'s for.'];
        }
        $r = $this->scorer->score($L, $item);
        $sg = $this->suggester->suggest($L, $item);
        $listing = Listing::withoutGlobalScopes()->updateOrCreate(['shopper_id' => (int) $item->user_id, 'external_id' => 'link-'.substr(sha1($url), 0, 16)], [
            'wishlist_item_id' => $item->id, 'source' => self::source($url), 'url' => $url,
            'image_url' => $image, 'images' => $images,
            'title' => mb_substr($title, 0, 250), 'body' => mb_substr($L['body'], 0, 5000) ?: null, 'details' => $L['details'] ?: null,
            'price' => $L['price'], 'location' => $L['location'],
            'score' => $r['score'] ?? -1,
            'reasons' => $r['score'] === null ? array_merge(['added by link; it doesn\'t mention what this item\'s search looks for'], $r['reasons'] ?? []) : $r['reasons'],
            'weight_limit_lbs' => $r['weight'] ?? null, 'dimensions' => $r['dimensions'] ?? null, 'fit' => $r['fit'] ?? null,
            'style_score' => $r['style'] ?? null, 'upgrade_score' => $r['upgrade']['score'] ?? null, 'upgrades' => $r['upgrade']['ideas'] ?? null,
            'suggested_room' => $sg['room'], 'suggestion' => $sg['text'],
            'status' => 'new', 'decided_at' => null, 'first_seen_at' => now(), 'last_seen_at' => now(),
        ]);

        return ['listing' => $listing, 'read' => $read, 'error' => null];
    }

    /** The active wishlist item this listing fits best. */
    private function bestItem(array $L): ?WishlistItem
    {
        return WishlistItem::where('active', true)->get()
            ->map(fn ($i) => [$i, $this->scorer->score($L, $i)['score']])
            ->filter(fn ($x) => $x[1] !== null)
            ->sortByDesc(fn ($x) => $x[1])
            ->first()[0] ?? null;
    }
}
