<?php

namespace App\Services;

use App\Models\WishlistItem;

class ListingScorer
{
    /** Signs of furniture that lasts and looks good. Matched as whole words. */
    public const QUALITY_GOOD = [
        'solid wood', 'hardwood', 'oak', 'walnut', 'maple', 'cherry', 'teak', 'mid century', 'mid-century', 'mcm',
        'dovetail', 'amish', 'stickley', 'ethan allen', 'room & board', 'room and board', 'crate & barrel',
        'crate and barrel', 'west elm', 'pottery barn', 'restoration hardware', 'arhaus', 'article', 'thomasville',
        'drexel', 'broyhill', 'herman miller', 'steelcase', 'knoll', 'leather', 'kiln dried', 'made in usa',
        'all wood', 'real wood', 'rogue', 'rep fitness', 'sonos', 'klipsch', 'epson', 'benq',
    ];

    /** Signs it won't last or won't look good. */
    public const QUALITY_BAD = [
        'particle board', 'particleboard', 'mdf', 'laminate', 'needs tlc', 'as is', 'as-is', 'broken', 'stains',
        'stained cushion', 'wobbly', 'torn', 'rips', 'ripped', 'pet hair', 'smells', 'smoker', 'missing parts',
        'needs repair', 'peeling', 'water damage', 'cracked',
    ];

    /** Dimensions in inches found in text, longest first, e.g. 84"x36"x30" or 7 ft. */
    public static function dimensions(string $text): array
    {
        $t = str_replace(['×', '”', '″'], ['x', '"', '"'], mb_strtolower($text));
        if (preg_match('/(\d{2,3}(?:\.\d+)?)\s*(?:"|in\b|inches|\'\')?\s*(?:[wldh]\s*)?x\s*(\d{2,3}(?:\.\d+)?)\s*(?:"|in\b|inches|\'\')?\s*(?:[wldh]\s*)?(?:x\s*(\d{2,3}(?:\.\d+)?))?/', $t, $m)) {
            $d = array_map('floatval', array_filter(array_slice($m, 1), fn ($v) => $v !== ''));
            rsort($d);

            return array_map(fn ($v) => (int) round($v), $d);
        }
        if (preg_match('/\b(\d{1,2}(?:\.\d)?)\s*(?:ft|feet|foot)\b/', $t, $m) && $m[1] >= 3 && $m[1] <= 14) {
            return [(int) round($m[1] * 12)];
        }

        return [];
    }

    /**
     * Warm industrial on the house's gray, dark brown and black, used until the design book
     * supplies its own "style_fit" words.
     */
    public const STYLE_FIT = [
        'positive' => [
            'black metal', 'matte black', 'iron', 'wrought iron', 'steel', 'metal frame', 'industrial', 'reclaimed',
            'reclaimed wood', 'leather', 'cognac', 'walnut', 'espresso', 'dark wood', 'dark brown', 'charcoal',
            'gray', 'grey', 'mango wood', 'acacia', 'live edge', 'concrete', 'edison', 'pipe', 'factory', 'loft',
            'mid century', 'mid-century', 'canvas', 'wool', 'jute', 'bronze', 'rustic modern',
        ],
        'negative' => [
            'high gloss', 'glossy white', 'white lacquer', 'lacquer', 'glam', 'mirrored', 'crystal', 'pastel',
            'pink', 'baby blue', 'navy', 'shabby chic', 'french provincial', 'ornate', 'victorian', 'gold leaf',
            'white wicker', 'country cottage', 'golden oak', 'honey oak', 'pine finish', 'floral', 'cherry finish',
        ],
    ];

    /**
     * Style words for an item's shopper: a friend's from their onboarding quiz, else Rich's design book.
     *
     * @return array{positive:array<string>, negative:array<string>}
     */
    public static function styleWords(?WishlistItem $item = null): array
    {
        if ($item && ! $item->isOwners()) {
            $st = $item->user?->style ?? [];
            $norm = fn (array $w) => array_values(array_unique(array_map('mb_strtolower', $w)));

            return ['positive' => $norm($st['positive'] ?? []), 'negative' => $norm($st['negative'] ?? [])];
        }
        $design = DesignImporter::design();
        $fit = $design['style_fit'] ?? $design['style']['fit'] ?? null;
        $norm = fn (array $w) => array_values(array_unique(array_map('mb_strtolower', $w)));

        return $fit && (! empty($fit['positive']) || ! empty($fit['negative']))
            ? ['positive' => $norm($fit['positive'] ?? []), 'negative' => $norm($fit['negative'] ?? [])]
            : self::STYLE_FIT;
    }

    /** Built-in quality words plus any from the imported design book (quality_signals). */
    public static function qualityWords(): array
    {
        static $cache = null;
        if ($cache !== null && ! app()->runningUnitTests()) {
            return $cache;
        }
        $signals = DesignImporter::design()['quality_signals'] ?? [];
        $norm = fn (array $w) => array_values(array_unique(array_map('mb_strtolower', $w)));

        return $cache = [
            'good' => $norm(array_merge(self::QUALITY_GOOD, $signals['positive'] ?? [])),
            'bad' => $norm(array_merge(self::QUALITY_BAD, $signals['negative'] ?? [])),
        ];
    }

    /** Whole word or phrase, allowing a plural: "cat" matches "cats" but not "location" or "catalog". */
    private static function hasWord(string $text, string $word): bool
    {
        return (bool) preg_match('/(?<![a-z0-9])'.preg_quote(mb_strtolower($word), '/').'(?:s|es)?(?![a-z0-9])/u', $text);
    }

    /** Matches at the start of a word, so stems work: "cubb" matches "cubby" and "cubbies". */
    private static function startsWord(string $text, string $stem): bool
    {
        return (bool) preg_match('/(?<![a-z0-9])'.preg_quote(mb_strtolower($stem), '/').'/u', $text);
    }

    /**
     * How well a listing matches the agreed style, 0 to 10. 5 means nothing either way.
     * Style words from the design book count most; what swipes taught counts too.
     */
    public static function styleScore(string $text, ?WishlistItem $item = null): int
    {
        $text = mb_strtolower($text);
        $style = self::styleWords($item);
        $fits = count(array_filter($style['positive'], fn ($w) => self::hasWord($text, $w)));
        $clash = count(array_filter($style['negative'], fn ($w) => self::hasWord($text, $w)));
        $p = PreferenceLearner::current($item?->user_id);
        $has = fn ($w) => (bool) preg_match('/(?<![a-z])'.preg_quote($w, '/').'(?![a-z])/', $text);
        $likes = count(array_filter(array_keys($p['likes'] ?? []), $has));
        $dislikes = count(array_filter(array_keys($p['dislikes'] ?? []), $has));

        $score = 5 + 1.5 * min($fits, 4) - 2.5 * min($clash, 2) + min($likes, 2) - 1.5 * min($dislikes, 2);

        return (int) max(0, min(10, round($score)));
    }

    /** Weight limits stated in text, e.g. "rated 800 lbs" or "holds 250lb". */
    public static function weightLimits(string $text): array
    {
        preg_match_all('/(\d{3,4})\s*(?:\+\s*)?(?:lb|lbs|pounds?|#)\b/i', $text, $m);
        $w = array_values(array_unique(array_filter(array_map('intval', $m[1]), fn ($n) => $n >= 100 && $n <= 3000)));
        sort($w);

        return $w;
    }

    /**
     * @param  array{title:string,price:?int,location:string,body?:string}  $listing
     * @return array{score:?int, reasons:array<string>, weight:?int, dimensions?:?string} score null means filtered out
     */
    public function score(array $listing, WishlistItem $item): array
    {
        $details = $listing['details'] ?? [];
        $text = mb_strtolower($listing['title'].' '.($listing['body'] ?? '').' '.\App\Models\Listing::detailsText($details));
        $title = mb_strtolower($listing['title']);

        $must = $item->must_any ?? [];
        if ($must && ! collect($must)->contains(fn ($k) => self::startsWord($text, $k))) {
            return ['score' => null, 'reasons' => ['no required keyword'], 'weight' => null];
        }
        foreach ($item->exclude ?? [] as $bad) {
            if (self::hasWord($text, $bad)) {
                return ['score' => null, 'reasons' => ["excluded: {$bad}"], 'weight' => null];
            }
        }

        $s = 3;
        $why = [];
        // Things Rich would rather not have (leather on the sectional): a markdown, and no bonus for them below.
        $avoid = array_values(array_filter($item->avoid ?? [], fn ($w) => self::hasWord($text, $w)));
        $notAvoided = fn (string $w) => ! collect($item->avoid ?? [])->contains(fn ($a) => str_contains($w, mb_strtolower($a)) || str_contains(mb_strtolower($a), $w));
        if ($avoid) {
            $s -= 4;
            $why[] = 'not what you want: '.implode(', ', array_slice($avoid, 0, 2));
        }
        $hits = array_values(array_filter($item->boost ?? [], fn ($b) => self::hasWord($text, $b)));
        if ($hits) {
            $s += min(count($hits), 3);
            $why[] = 'has '.implode(', ', array_slice($hits, 0, 3));
        }
        if (collect($item->queries)->contains(fn ($q) => str_contains($title, mb_strtolower($q)))) {
            $s += 1;
        }

        $price = $listing['price'];
        $cap = $item->max_price;
        if ($price !== null && $cap) {
            if ($price === 0) {
                $s += 3;
                $why[] = 'free';
            } elseif ($price <= $cap * 0.5) {
                $s += 2;
                $why[] = 'well under budget';
            } elseif ($price <= $cap) {
                $s += 1;
            } else {
                return ['score' => null, 'reasons' => ['over budget'], 'weight' => null];
            }
        }

        // The seller's own "condition" field on Craigslist.
        $condition = mb_strtolower((string) ($details['condition'] ?? ''));
        [$cs, $cw] = match ($condition) {
            'new' => [2, 'condition: new'],
            'like new' => [2, 'condition: like new'],
            'excellent' => [1, 'condition: excellent'],
            'fair' => [-1, 'condition: fair'],
            'salvage' => [-3, 'condition: salvage'],
            default => [0, null],
        };
        if ($cw) {
            $s += $cs;
            $why[] = $cw;
        }

        if ($item->quality_matters ?? true) {
            $words = self::qualityWords();
            // "smoke free" and "pet free" are good news, not warnings.
            $plain = preg_replace('/\b(smoke|smoking|pet|pets)[\s-]*free\b|\bnon[\s-]*smok\w*|\bno (smoke|smoking|pets)\b/', ' ', $text);
            $good = array_values(array_filter($words['good'], fn ($w) => $notAvoided($w) && self::hasWord($text, $w)));
            $bad = array_values(array_filter($words['bad'], fn ($w) => self::hasWord($plain, $w)));
            if ($good) {
                $s += min(count($good), 3);
                $why[] = 'quality: '.implode(', ', array_slice($good, 0, 3));
            }
            if ($bad) {
                $s -= 2 * min(count($bad), 2);
                $why[] = 'watch out: '.implode(', ', array_slice($bad, 0, 2));
            }
        }

        if ($item->quality_matters ?? true) {
            $style = self::styleWords($item);
            $fits = array_values(array_filter($style['positive'], fn ($w) => $notAvoided($w) && self::hasWord($text, $w)));
            $clash = array_values(array_filter($style['negative'], fn ($w) => self::hasWord($text, $w)));
            if ($fits) {
                $s += min(count($fits), 2);
                $why[] = 'fits the style: '.implode(', ', array_slice($fits, 0, 3));
            }
            if ($clash) {
                $s -= 2;
                $why[] = 'style clash: '.implode(', ', array_slice($clash, 0, 2));
            }
        }

        $dims = self::dimensions($text);
        $fit = app(RoomFit::class)->check($text, $item);
        match ($fit['status']) {
            'fits' => [$s += 2, $why[] = mb_strtolower($fit['label'])],
            'tight' => [$why[] = 'tight fit: '.lcfirst(rtrim($fit['notes'][1] ?? $fit['notes'][0], '.'))],
            'too_big' => [$s -= 5, $why[] = 'too big: '.lcfirst(rtrim($fit['notes'][0], '.'))],
            default => $fit['label'] === 'No size listed' ? [$why[] = 'no size listed, ask for measurements'] : null,
        };

        $fit['tall'] = $item->wantsTall() ? app(TallFit::class)->check($text, $item) : ['status' => 'n/a', 'note' => null];
        if ($fit['tall']['status'] === 'good') {
            $s += 2;
            $why[] = 'tall-friendly';
        } elseif ($fit['tall']['status'] === 'warn') {
            $s -= 3;
            $why[] = $item->isOwners() ? "may be small for 6'5\"" : 'may be small for a tall person';
        }

        $loc = mb_strtolower($listing['location'] ?? '');
        if ($loc !== '' && $item->isOwners() && collect(array_slice(config('sparkhouse.nearby_towns'), 0, 6))->contains(fn ($t) => str_contains($loc, $t))) {
            $s += 1;
            $why[] = 'close by';
        }

        $weight = null;
        if ($need = $item->min_weight_lbs) {
            $w = self::weightLimits($text);
            if ($w) {
                $weight = max($w);
                if ($weight >= $need) {
                    $s += 4;
                    $why[] = "states {$weight} lb limit";
                } else {
                    $s -= 3;
                    $why[] = "only {$weight} lb stated";
                }
            } else {
                $why[] = 'weight limit not stated, ask seller';
            }
        }

        [$learned, $learnedWhy] = PreferenceLearner::apply($text, $item->slug, $price, $listing['location'] ?? null, RoomFit::measure($text)['w'], $item->user_id);
        $s += $learned;
        array_push($why, ...$learnedWhy);

        [$like, $likeWhy] = Examples::apply($text, $item, RoomFit::measure($text)['w']);
        $s += $like;
        array_push($why, ...$likeWhy);

        // Lower-priority guesses need a better listing to alert.
        $s -= max(0, $item->priority - 2);

        return ['score' => $s, 'reasons' => $why, 'weight' => $weight, 'dimensions' => $dims ? implode(' x ', $dims).'"' : null, 'fit' => $fit, 'style' => self::styleScore($text, $item),
            'upgrade' => app(UpgradeAdvisor::class)->advise($text, $item)];
    }
}
