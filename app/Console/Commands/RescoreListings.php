<?php

namespace App\Console\Commands;

use App\Models\Listing;
use App\Services\ListingScorer;
use App\Services\RoomSuggester;
use Illuminate\Console\Command;

class RescoreListings extends Command
{
    protected $signature = 'sparkhouse:rescore';

    protected $description = 'Re-score saved listings and refresh room suggestions after changing the wishlist or scoring rules (no alerts are sent)';

    public function handle(ListingScorer $scorer, RoomSuggester $suggester): int
    {
        $changed = 0;
        Listing::with('wishlistItem')->whereIn('status', ['new', 'rejected'])->orderBy('id')->chunkById(200, function ($chunk) use ($scorer, $suggester, &$changed) {
            foreach ($chunk as $l) {
                $r = $scorer->score(['title' => $l->title, 'body' => $l->body ?? '', 'price' => $l->price, 'location' => $l->location], $l->wishlistItem);
                $status = $r['score'] === null ? 'rejected' : 'new';
                $score = $r['score'] ?? -1;
                if ($score !== $l->score || $status !== $l->status) {
                    $changed++;
                }
                $sg = $r['score'] !== null ? $suggester->suggest(['title' => $l->title, 'body' => $l->body ?? ''], $l->wishlistItem) : ['room' => null, 'text' => null];
                $l->update(['suggested_room' => $sg['room'], 'suggestion' => $sg['text'], 'score' => $score, 'reasons' => $r['reasons'], 'status' => $status,
                    'weight_limit_lbs' => $r['weight'] ?? $l->weight_limit_lbs, 'dimensions' => $r['dimensions'] ?? $l->dimensions]);
            }
        });
        // Hide reposts: keep the oldest of each item/title/price group.
        $dupes = Listing::where('status', 'new')->get()
            ->groupBy(fn ($l) => $l->wishlist_item_id.'|'.mb_strtolower($l->title).'|'.$l->price)
            ->flatMap(fn ($g) => $g->sortBy('first_seen_at')->slice(1));
        foreach ($dupes as $d) {
            $d->update(['status' => 'rejected', 'reasons' => ['repost of a listing already seen']]);
        }
        $this->info("Re-scored listings: {$changed} changed, {$dupes->count()} reposts hidden.");

        return self::SUCCESS;
    }
}
