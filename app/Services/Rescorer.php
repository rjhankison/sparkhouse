<?php

namespace App\Services;

use App\Models\Listing;

/** Re-scores undecided listings, and refreshes notes on kept or parked ones without changing their status. Sends no alerts. */
class Rescorer
{
    public function __construct(private ListingScorer $scorer, private RoomSuggester $suggester) {}

    /** @return array{changed:int, reposts:int} */
    public function run(): array
    {
        $changed = 0;
        Listing::with('wishlistItem')
            ->where(fn ($q) => $q->whereIn('status', ['new', 'rejected'])->whereNull('decided_at')
                ->orWhereIn('status', ['interested', 'later']))
            ->orderBy('id')
            ->chunkById(200, function ($chunk) use (&$changed) {
                foreach ($chunk as $l) {
                    if (! $l->wishlistItem) {
                        continue;
                    }
                    $L = ['title' => $l->title, 'body' => $l->body ?? '', 'details' => $l->details ?? [], 'price' => $l->price, 'location' => $l->location];
                    $r = $this->scorer->score($L, $l->wishlistItem);
                    // Kept or parked matches get fresh notes and scores but keep their status.
                    // So are ones Rich added by link: he chose them, so filters never hide them.
                    $decided = in_array($l->status, ['interested', 'later'], true) || ($l->source && $l->source !== 'craigslist');
                    $status = $decided ? $l->status : ($r['score'] === null ? 'rejected' : 'new');
                    $score = $r['score'] ?? ($decided ? 0 : -1);
                    if ($score !== $l->score || $status !== $l->status) {
                        $changed++;
                    }
                    if ($decided && $r['score'] === null) {
                        // Kept or parked but no longer passes the search (the item changed): keep the
                        // status, but drop it to the bottom and say why, instead of keeping an old high score.
                        $note = 'no longer matches the search: '.implode(', ', $r['reasons']);
                        if ($l->score !== 0 || ($l->reasons[0] ?? null) !== $note) {
                            $l->update(['score' => 0, 'reasons' => [$note]]);
                        }

                        continue;
                    }
                    // Keep who found it (finds from family), whatever the new reasons say.
                    $r['reasons'] = array_values(array_unique(array_merge(array_filter($l->reasons ?? [], fn ($x) => str_starts_with((string) $x, 'found by ')), $r['reasons'] ?? [])));
                    $sg = $r['score'] !== null ? $this->suggester->suggest($L, $l->wishlistItem) : ['room' => null, 'text' => null];
                    $l->update(['suggested_room' => $sg['room'], 'suggestion' => $sg['text'], 'score' => $score, 'reasons' => $r['reasons'],
                        'status' => $status, 'fit' => $r['fit'] ?? null, 'style_score' => $r['style'] ?? null,
                        'upgrade_score' => $r['upgrade']['score'] ?? null, 'upgrades' => $r['upgrade']['ideas'] ?? null,
                        'weight_limit_lbs' => $r['weight'] ?? $l->weight_limit_lbs, 'dimensions' => $r['dimensions'] ?? $l->dimensions]);
                }
            });
        // Hide reposts: keep the oldest of each item/title/price group.
        $dupes = Listing::where('status', 'new')->where('source', 'craigslist')->get()
            ->groupBy(fn ($l) => $l->wishlist_item_id.'|'.mb_strtolower($l->title).'|'.$l->price)
            ->flatMap(fn ($g) => $g->sortBy('first_seen_at')->slice(1));
        foreach ($dupes as $d) {
            $d->update(['status' => 'rejected', 'reasons' => ['repost of a listing already seen']]);
        }

        return ['changed' => $changed, 'reposts' => $dupes->count()];
    }
}
