<?php

namespace App\Services;

use App\Models\Listing;
use App\Models\PollRun;
use App\Models\WishlistItem;
use App\Support\PlanRooms;
use Closure;
use Throwable;

class ListingPoller
{
    public function __construct(
        private Craigslist $craigslist,
        private ListingScorer $scorer,
        private Ntfy $ntfy,
        private RoomSuggester $suggester,
    ) {}

    /**
     * @param  Closure(string):void|null  $log
     * @param  array<int>|null  $onlyItemIds  search just these wishlist items (manual runs)
     * @param  int|null  $onlyUserId  search just one friend's items (their first search, their "Search everything")
     */
    public function run(bool $dry = false, ?Closure $log = null, ?array $onlyItemIds = null, ?int $onlyUserId = null): PollRun
    {
        $log ??= fn () => null;
        $delay = (float) config('sparkhouse.craigslist.delay_seconds');
        $alertScore = (int) config('sparkhouse.alert_score');
        // First real run: one summary push instead of a flood.
        $firstRun = ! PollRun::query()->exists();
        $run = new PollRun(['started_at' => now()]);
        $hits = [];
        $blocked = null;

        // Everyone's items: Rich's in his area, each friend's in theirs (friends still setting up are skipped).
        $items = WishlistItem::withoutGlobalScope('shopper')->with('user')
            ->when($onlyItemIds, fn ($q) => $q->whereIn('id', $onlyItemIds), fn ($q) => $q->where('active', true))
            ->when($onlyUserId, fn ($q) => $q->where('user_id', $onlyUserId))
            ->where(fn ($q) => $q->whereNull('user_id')->orWhereHas('user', fn ($u) => $u->whereNotNull('onboarded_at')))
            ->orderByRaw('user_id is not null')->orderBy('priority')->get();
        foreach ($items as $item) {
            $area = $item->user?->searchArea();
            foreach ($item->categories() as $cat) {
                foreach ($item->queries as $q) {
                    try {
                        $results = $this->craigslist->search($cat, $q, $item->max_price, $area);
                        $run->searches++;
                        $run->parsed += count($results);
                    } catch (CraigslistBlocked $e) {
                        $blocked = $e->getMessage();
                        break 3;
                    } catch (Throwable $e) {
                        $log("  ! {$q}: {$e->getMessage()}");

                        continue;
                    }

                    foreach ($results as $L) {
                        // One row per post per person, under whichever of their items it fits best.
                        $existing = Listing::withoutGlobalScopes()->where('shopper_id', (int) $item->user_id)->where('external_id', $L['external_id'])->first();
                        if ($existing) {
                            if (! $dry) {
                                $existing->update(['last_seen_at' => now()]);
                                // Moved to an item it fits better and now a strong match: it counts as found this run.
                                if ($this->moveIfBetter($existing, $item, $L) && $existing->score >= $alertScore) {
                                    $hits[] = $existing->setRelation('wishlistItem', $item);
                                }
                            }

                            continue;
                        }
                        // Read the full listing for promising ones: weight limits, size and quality live in the description.
                        $pre = $this->scorer->score($L, $item)['score'];
                        if ($pre !== null && ($item->min_weight_lbs || $pre >= $alertScore - 2)) {
                            try {
                                $this->pause($delay);
                                $posting = $this->craigslist->fetchPosting($L['url']);
                                $L['body'] = $posting['body'];
                                $L['image'] = $posting['image'];
                                $L['images'] = $posting['images'] ?? [];
                                $L['details'] = $posting['details'] ?? [];
                            } catch (Throwable) {
                            }
                        }
                        $r = $this->scorer->score($L, $item);
                        // Reposts: same title and price, or the same photo, already seen by this person recently.
                        if ($r['score'] !== null && $this->isRepost((int) $item->user_id, $L)) {
                            $r = ['score' => null, 'reasons' => ['repost of a listing already seen'], 'weight' => null];
                        }
                        $suggestion = $r['score'] !== null ? $this->suggester->suggest($L, $item) : ['room' => null, 'text' => null];
                        $listing = new Listing([
                            'wishlist_item_id' => $item->id,
                            'source' => 'craigslist',
                            'external_id' => $L['external_id'],
                            'url' => $L['url'],
                            'image_url' => $L['image'] ?? null,
                            'images' => $L['images'] ?? null,
                            'title' => mb_substr($L['title'], 0, 250),
                            'body' => isset($L['body']) ? mb_substr($L['body'], 0, 5000) : null,
                            'details' => $L['details'] ?? null,
                            'price' => $L['price'],
                            'location' => $L['location'],
                            'score' => $r['score'] ?? -1,
                            'reasons' => $r['reasons'],
                            'weight_limit_lbs' => $r['weight'],
                            'dimensions' => $r['dimensions'] ?? null,
                            'fit' => $r['fit'] ?? null,
                            'style_score' => $r['style'] ?? null,
                            'upgrade_score' => $r['upgrade']['score'] ?? null,
                            'upgrades' => $r['upgrade']['ideas'] ?? null,
                            'suggested_room' => $suggestion['room'],
                            'suggestion' => $suggestion['text'],
                            'status' => $r['score'] === null ? 'rejected' : 'new',
                            'first_seen_at' => now(),
                            'last_seen_at' => now(),
                        ]);
                        $dry || $listing->save();
                        if ($r['score'] !== null && $r['score'] >= $alertScore) {
                            $hits[] = $listing->setRelation('wishlistItem', $item);
                        }
                    }
                    $this->pause($delay);
                }
            }
        }

        // Phone alerts are Rich's; friends hear about matches by email (sparkhouse:friend-emails).
        $hits = collect($hits)->filter(fn (Listing $h) => $h->wishlistItem->isOwners());
        // One alert per listing, under its best-matching item.
        $hits = collect($hits)->sortByDesc('score')->unique('external_id')->values();
        $run->new_matches = $hits->count();
        $run->blocked = $blocked;
        $run->finished_at = now();

        $log("{$run->searches} searches, {$run->parsed} listings read, {$hits->count()} new good matches".($blocked ? ", BLOCKED: {$blocked}" : ''));
        foreach ($hits as $h) {
            $log("  [{$h->score}] {$h->wishlistItem->slug}: {$h->title} {$h->priceLabel()} {$h->url}");
        }
        if ($dry) {
            return $run;
        }

        $this->notify($hits, $firstRun, $blocked, $run);
        $run->save();

        return $run;
    }

    private function notify($hits, bool $firstRun, ?string $blocked, PollRun $run): void
    {
        if ($blocked && PollRun::latest('id')->take(2)->get()->filter(fn ($r) => $r->blocked)->count() === 2) {
            $this->ntfy->send('Sparkhouse: Craigslist is refusing searches',
                'Three runs in a row were refused. Results will be missing until this clears.', tags: 'warning', priority: 'high');
        }
        if ($run->searches >= 20 && $run->parsed === 0) {
            $this->ntfy->send('Sparkhouse: Craigslist page format changed?',
                'Searches worked but no listings could be read. The parser probably needs an update.', tags: 'warning');
        }

        if ($firstRun && $hits->isNotEmpty()) {
            $top = $hits->take(5)->map(fn ($h) => "- {$h->title} ({$h->priceLabel()})".($h->suggested_room ? ' for '.PlanRooms::the($h->suggested_room) : ''))->implode("\n");
            $this->ntfy->send("Sparkhouse alerts are live: {$hits->count()} matches to start", $top."\nOpen Sparkhouse for the full list.", tags: 'tada');
            Listing::whereIn('id', $hits->pluck('id'))->update(['notified_at' => now()]);

            return;
        }

        // After the first run, matches wait for the evening summary (sparkhouse:daily) instead of one push each.
    }

    private function isRepost(int $shopperId, array $L): bool
    {
        return Listing::withoutGlobalScopes()->where('shopper_id', $shopperId)
            ->where('external_id', '!=', $L['external_id'])
            ->where('status', '!=', 'rejected')
            ->where('first_seen_at', '>=', now()->subDays(21))
            ->where(fn ($q) => $q->where(fn ($t) => $t->whereRaw('lower(title) = ?', [mb_strtolower($L['title'])])->where('price', $L['price']))
                ->when(! empty($L['image']), fn ($t) => $t->orWhere('image_url', $L['image'])))
            ->exists();
    }

    /**
     * The same post turned up under another of the person's items (a "sofa and loveseat" set). If no one
     * has decided on it yet and this item fits it better, move it here; it stays one card either way.
     */
    private function moveIfBetter(Listing $existing, WishlistItem $item, array $L): bool
    {
        if ($existing->wishlist_item_id === $item->id || $existing->decided_at || ! in_array($existing->status, ['new', 'rejected'], true)
            || in_array('repost of a listing already seen', $existing->reasons ?? [], true)) {
            return false;
        }
        $L += ['body' => $existing->body ?? '', 'details' => $existing->details ?? [], 'image' => $existing->image_url];
        $r = $this->scorer->score($L, $item);
        if ($r['score'] === null || $r['score'] <= $existing->score) {
            return false;
        }
        if ($this->isRepost((int) $item->user_id, $L)) {
            $existing->update(['status' => 'rejected', 'score' => -1, 'reasons' => ['repost of a listing already seen']]);

            return false;
        }
        $suggestion = $this->suggester->suggest($L, $item);
        $existing->update([
            'wishlist_item_id' => $item->id, 'status' => 'new', 'score' => $r['score'], 'reasons' => $r['reasons'],
            'weight_limit_lbs' => $r['weight'], 'dimensions' => $r['dimensions'] ?? null, 'fit' => $r['fit'] ?? null,
            'style_score' => $r['style'] ?? null, 'upgrade_score' => $r['upgrade']['score'] ?? null, 'upgrades' => $r['upgrade']['ideas'] ?? null,
            'suggested_room' => $suggestion['room'], 'suggestion' => $suggestion['text'],
        ]);

        return true;
    }

    private function pause(float $seconds): void
    {
        if ($seconds > 0) {
            usleep((int) ($seconds * 1_000_000));
        }
    }
}
