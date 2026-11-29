<?php

namespace App\Services;

use App\Models\Listing;
use App\Models\ListingFeedback;
use App\Models\Setting;
use App\Support\Dim;

/**
 * Learns Rich's taste from swipes: words that keep showing up in matches he passes on
 * (or keeps), price and size limits per item, and towns that are too far. The scorer
 * applies what it learns, and the Style page shows it.
 */
class PreferenceLearner
{
    /** Colors, finishes, materials and styles worth learning from, on top of the scorer's word lists. */
    public const VOCAB = [
        'white', 'black', 'gray', 'grey', 'brown', 'espresso', 'cherry', 'oak', 'pine', 'walnut', 'maple', 'birch',
        'mahogany', 'navy', 'blue', 'red', 'green', 'olive', 'pink', 'purple', 'yellow', 'beige', 'cream', 'tan',
        'ivory', 'gold', 'brass', 'silver', 'chrome', 'nickel', 'glass', 'mirror', 'wicker', 'rattan', 'cane',
        'velvet', 'leather', 'faux leather', 'bonded leather', 'microfiber', 'linen', 'fabric', 'plush', 'tufted',
        'metal', 'steel', 'iron', 'wood', 'solid wood', 'laminate', 'veneer', 'distressed', 'painted', 'farmhouse',
        'modern', 'contemporary', 'traditional', 'rustic', 'industrial', 'mid century', 'scandinavian', 'boho',
        'coastal', 'glam', 'cottage', 'vintage', 'antique', 'reclaimed', 'live edge', 'sleigh', 'canopy',
        'ikea', 'ashley', 'wayfair', 'target', 'walmart',
    ];

    public const SETTING = 'learned_prefs';

    /** @var array<string, array> learned prefs per shopper */
    private static array $cache = [];

    /** Where a shopper's learned taste is kept: Rich's under the original key, a friend's under their id. */
    public static function key(?int $userId = null): string
    {
        return $userId ? self::SETTING.':user:'.$userId : self::SETTING;
    }

    /** What's been learned for a shopper (null: Rich). */
    public static function current(?int $userId = null): array
    {
        $k = self::key($userId);
        if (! isset(self::$cache[$k]) || app()->runningUnitTests()) {
            self::$cache[$k] = Setting::get($k, []) ?: [];
        }

        return self::$cache[$k];
    }

    public static function forget(): void
    {
        self::$cache = [];
    }

    /** Rebuild what's learned from every swipe so far, for one shopper (null: Rich). */
    public function rebuild(?int $userId = null): array
    {
        $vocab = $this->vocab();
        $words = [];       // word => ['no' => n, 'yes' => n]
        $prices = [];      // slug => [declined prices]
        $big = [];         // slug => [declined longest sides]
        $small = [];       // slug => [declined longest sides]
        $towns = [];
        $wrong = [];
        $reasons = [];
        $notes = [];

        $rows = ListingFeedback::with(['listing' => fn ($q) => $q->withoutGlobalScopes(), 'listing.wishlistItem' => fn ($q) => $q->withoutGlobalScopes()])
            ->orderBy('id')->get()
            ->filter(fn ($f) => $f->listing?->wishlistItem && $f->listing->wishlistItem->user_id === $userId)->values();
        foreach ($rows as $f) {
            $l = $f->listing;
            if (! $l || ! $l->wishlistItem) {
                continue;
            }
            $slug = $l->wishlistItem->slug;
            $text = mb_strtolower($l->title.' '.$l->body);
            $found = array_values(array_filter($vocab, fn ($w) => preg_match('/(?<![a-z])'.preg_quote($w, '/').'(?![a-z])/', $text)));
            $r = $f->reasons ?? [];
            foreach ($r as $key) {
                $reasons[$key] = ($reasons[$key] ?? 0) + 1;
            }

            if ($f->verdict === 'keep') {
                foreach ($found as $w) {
                    $words[$w]['yes'] = ($words[$w]['yes'] ?? 0) + 1;
                }

                continue;
            }
            if (array_intersect($r, ['wrong_style', 'wrong_color', 'poor_quality'])) {
                foreach ($found as $w) {
                    $words[$w]['no'] = ($words[$w]['no'] ?? 0) + 1;
                }
            }
            $long = RoomFit::measure($text)['w'];
            if (in_array('too_pricey', $r, true) && $l->price) {
                $prices[$slug][] = $l->price;
            }
            if (in_array('too_big', $r, true) && $long) {
                $big[$slug][] = $long;
            }
            if (in_array('too_small', $r, true) && $long) {
                $small[$slug][] = $long;
            }
            if (in_array('too_far', $r, true) && $l->location) {
                $t = mb_strtolower(trim($l->location));
                $towns[$t] = ($towns[$t] ?? 0) + 1;
            }
            if (in_array('wrong_item', $r, true)) {
                $wrong[$slug] = ($wrong[$slug] ?? 0) + 1;
            }
            if ($f->note) {
                $notes[] = ['note' => $f->note, 'title' => $l->title, 'at' => $f->created_at?->toIso8601String()];
            }
        }

        $dislikes = collect($words)->filter(fn ($c) => ($c['no'] ?? 0) >= 2 && ($c['no'] ?? 0) > 2 * ($c['yes'] ?? 0))
            ->map(fn ($c) => $c['no'] ?? 0)->sortDesc()->all();
        $likes = collect($words)->filter(fn ($c) => ($c['yes'] ?? 0) >= 2 && ($c['yes'] ?? 0) > ($c['no'] ?? 0))
            ->map(fn ($c) => $c['yes'] ?? 0)->sortDesc()->all();

        $prefs = [
            'updated_at' => now()->toIso8601String(),
            'swipes' => ['keep' => $rows->where('verdict', 'keep')->count(), 'decline' => $rows->where('verdict', 'decline')->count()],
            'reasons' => collect($reasons)->sortDesc()->all(),
            'dislikes' => $dislikes,
            'likes' => $likes,
            // Soft caps: just under the cheapest price he called too pricey.
            'price_caps' => collect($prices)->map(fn ($p) => (int) floor(min($p) * 0.9))->all(),
            'max_long' => collect($big)->map(fn ($s) => min($s) - 1)->all(),
            'min_long' => collect($small)->map(fn ($s) => max($s) + 1)->all(),
            'far_towns' => array_keys($towns),
            'wrong_item' => $wrong,
            'notes' => array_slice(array_reverse($notes), 0, 20),
        ];
        Setting::put(self::key($userId), $prefs);
        self::$cache[self::key($userId)] = $prefs;

        return $prefs;
    }

    /** Record a swipe, relearn, and re-score open matches so the queue reflects it. */
    public function record(Listing $listing, string $verdict, array $reasons = [], ?string $note = null): void
    {
        $listing->feedback()->create(['verdict' => $verdict, 'reasons' => array_values($reasons), 'note' => $note ?: null]);
        $userId = $listing->wishlistItem?->user_id;
        $before = Setting::get(self::key($userId));
        $after = $this->rebuild($userId);
        if ($this->scoringChanged($before, $after)) {
            app(Rescorer::class)->run();
        }
    }

    private function scoringChanged(?array $a, array $b): bool
    {
        $keys = ['dislikes', 'likes', 'price_caps', 'max_long', 'min_long', 'far_towns'];

        return collect($keys)->contains(fn ($k) => json_encode($a[$k] ?? []) !== json_encode($b[$k] ?? []));
    }

    private function vocab(): array
    {
        $style = ListingScorer::styleWords();
        $q = ListingScorer::qualityWords();

        return array_values(array_unique(array_map('mb_strtolower', array_merge(self::VOCAB, $style['positive'], $style['negative'], $q['good'], $q['bad']))));
    }

    /**
     * Score change and reasons from what's been learned.
     *
     * @return array{0:int, 1:array<string>}
     */
    public static function apply(string $text, string $slug, ?int $price, ?string $location, ?int $long, ?int $userId = null): array
    {
        $p = self::current($userId);
        if (! $p) {
            return [0, []];
        }
        $s = 0;
        $why = [];
        $has = fn ($w) => (bool) preg_match('/(?<![a-z])'.preg_quote($w, '/').'(?![a-z])/', $text);

        $no = array_values(array_filter(array_keys($p['dislikes'] ?? []), $has));
        if ($no) {
            $s -= min(count($no), 3);
            $why[] = 'you usually pass on: '.implode(', ', array_slice($no, 0, 3));
        }
        $yes = array_values(array_filter(array_keys($p['likes'] ?? []), $has));
        if ($yes) {
            $s += min(count($yes), 2);
            $why[] = 'like ones you kept: '.implode(', ', array_slice($yes, 0, 3));
        }
        if ($price && ($cap = $p['price_caps'][$slug] ?? null) && $price > $cap) {
            $s -= 2;
            $why[] = "pricier than you like for this (about \${$cap})";
        }
        if ($long && ($max = $p['max_long'][$slug] ?? null) && $long > $max) {
            $s -= 3;
            $why[] = 'bigger than ones you said were too big, over '.Dim::ft($max);
        }
        if ($long && ($min = $p['min_long'][$slug] ?? null) && $long < $min) {
            $s -= 2;
            $why[] = 'smaller than ones you said were too small, under '.Dim::ft($min);
        }
        $loc = mb_strtolower(trim((string) $location));
        if ($loc !== '' && in_array($loc, $p['far_towns'] ?? [], true)) {
            $s -= 2;
            $why[] = "{$location} was too far before";
        }

        return [$s, $why];
    }
}
