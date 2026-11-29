<?php

namespace App\Services;

use App\Models\Find;
use App\Models\Listing;
use App\Models\WishlistExample;
use Illuminate\Support\Str;

/** What Rich can do with a find: put it in Swipe as a match, keep it as an example of the look, or dismiss it. */
class FindReview
{
    public function __construct(private ListingScorer $scorer, private RoomSuggester $suggester) {}

    /** The wishlist item a find would be a match for, if anything is shopping for its code. */
    public function item(Find $find)
    {
        return $find->piece?->wishlistItems()->orderByDesc('active')->orderBy('priority')->first();
    }

    public function toSwipe(Find $find): ?Listing
    {
        $item = $this->item($find);
        if (! $item) {
            return null;
        }
        $photos = $find->photoUrls(true);
        $title = Str::limit(trim(($find->note ? Str::before($find->note, "\n") : '') ?: ($find->piece?->name ?? 'Find')), 120, '');
        $L = ['title' => $title, 'body' => (string) $find->note, 'price' => $find->price, 'location' => null];
        $r = $this->scorer->score($L, $item);
        $listing = Listing::updateOrCreate(['shopper_id' => (int) $item->user_id, 'external_id' => 'find-'.$find->id], [
            'wishlist_item_id' => $item->id, 'source' => 'friend', 'url' => $find->url ?: ($photos[0] ?? rtrim(config('sparkhouse.public_url'), '/')),
            'title' => $find->fromLabel().'\'s find: '.$title, 'body' => $find->note, 'price' => $find->price,
            'image_url' => $photos[0] ?? null, 'images' => array_slice($photos, 1) ?: null,
            'score' => $r['score'] ?? 0,
            'reasons' => array_merge(['found by '.$find->fromLabel()], $r['reasons'] ?? []),
            'fit' => $r['fit'] ?? null, 'dimensions' => $r['dimensions'] ?? null, 'style_score' => $r['style'] ?? null,
            'suggested_room' => $find->room?->name, 'suggestion' => $find->code ? 'Found for '.$find->code.' '.$find->piece?->name.'.' : null,
            'status' => 'new', 'decided_at' => null, 'first_seen_at' => now(), 'last_seen_at' => now(),
        ]);
        $find->update(['status' => 'approved', 'listing_id' => $listing->id]);

        return $listing;
    }

    public function asExample(Find $find): WishlistExample
    {
        $photos = $find->photoUrls();
        $ex = WishlistExample::create([
            'code' => $find->code, 'piece_id' => $find->piece_id, 'wishlist_item_id' => $this->item($find)?->id,
            'source' => 'friend', 'status' => 'kept', 'url' => $find->url, 'store' => $find->fromLabel(),
            'title' => Str::limit($find->note ?: ($find->fromLabel().'\'s find'), 250, ''),
            'image_url' => $photos[0] ?? null, 'images' => array_slice($photos, 1) ?: null, 'price' => $find->price,
            'words' => Examples::lookWords((string) $find->note),
        ]);
        $find->update(['status' => 'approved']);

        return $ex;
    }
}
