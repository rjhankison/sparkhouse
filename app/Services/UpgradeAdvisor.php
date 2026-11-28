<?php

namespace App\Services;

use App\Models\WishlistItem;

/**
 * Cheap ways to make a thrifted piece look Warm Industrial, and how much they'd lift it.
 * "Upgradable" is 0 to 10: solid bones with a dated finish score high, particle board or
 * broken pieces score low, and things already in great shape have little left to gain.
 */
class UpgradeAdvisor
{
    /** Ideas by kind of piece: [idea, rough cost]. */
    public const IDEAS = [
        'sofa' => [
            ['Stretch slipcover in charcoal, olive or cognac', '$40-90'],
            ['Two wool or linen pillows in rust and ochre, plus a chunky throw', '$40-60'],
            ['Swap feet for black metal or walnut legs (most screw on)', '$25-40'],
            ['Upholstery cleaner rental or spot clean with an enzyme cleaner', '$15-35'],
        ],
        'wood' => [
            ['Restor-A-Finish in dark walnut to hide scratches and fade', '$12'],
            ['Howard Feed-N-Wax to bring back the sheen', '$10'],
            ['Matte black pulls or knobs (multi-packs)', '$20-40'],
            ['Rub n Buff in antique gold or graphite on existing hardware', '$9'],
        ],
        'paint' => [
            ['Sand lightly and paint with matte black or deep olive cabinet enamel', '$30-45'],
            ['Matte black pulls or knobs', '$20-40'],
        ],
        'table' => [
            ['Restor-A-Finish plus Howard Feed-N-Wax on the top', '$22'],
            ['Replace legs with black steel hairpin or U-legs', '$35-60'],
            ['Felt pads and tighten all the bolts so it stops rocking', '$8'],
        ],
        'metal' => [
            ['Flat or satin black spray paint (Rust-Oleum) for chipped or shiny metal', '$8-15'],
            ['Wire brush and a coat of paste wax on bare steel', '$12'],
        ],
        'bunk' => [
            ['Tighten every bolt and add thread locker to the top-bunk joints', '$8'],
            ['Restor-A-Finish on worn wood rails', '$12'],
            ['Clip-on reading light for each bunk and a ladder hook for pajamas', '$25-35'],
        ],
        'chair' => [
            ['Recover the seats with new fabric and a staple gun', '$15-25'],
            ['Flat black spray paint for metal frames', '$8-15'],
            ['Felt glides on every foot', '$6'],
        ],
        'lamp' => [
            ['New drum shade in linen or black', '$15-30'],
            ['2700K Edison-style LED bulbs', '$8-12'],
            ['Rub n Buff or black spray paint on a dated brass base', '$9'],
        ],
        'storage' => [
            ['Matching woven or felt bins', '$20-40'],
            ['Painted back panel in olive or charcoal (peel-and-stick works too)', '$10-20'],
            ['Name labels or tags for each kid', '$6'],
        ],
        'electronics' => [
            ['Clean the lens or grilles and check every input before you pay', '$0'],
            ['Cable sleeve or raceway to hide wires', '$10-15'],
        ],
        'mirror' => [
            ['Flat black spray paint on the frame', '$8'],
            ['Mirror clips or a French cleat so it hangs securely', '$10'],
        ],
        'rug' => [
            ['Rug pad so it stays put and feels thicker', '$20-30'],
            ['Rent a carpet cleaner for an afternoon', '$30'],
        ],
    ];

    /** Signs of good bones. */
    private const BONES = ['solid wood', 'hardwood', 'oak', 'walnut', 'maple', 'cherry', 'teak', 'mahogany', 'amish', 'dovetail',
        'steel', 'iron', 'metal frame', 'leather', 'heavy', 'sturdy', 'well built', 'quality', 'real wood', 'all wood', 'kiln dried'];

    /** Fixable flaws: a cheap fix changes the look a lot. */
    private const FIXABLE = ['scratch', 'scuff', 'worn', 'faded', 'dated', 'outdated', 'honey oak', 'golden oak', 'brass', 'orange',
        'needs refinish', 'refinish', 'needs paint', 'project', 'tlc', 'cosmetic', 'nicks', 'dings', 'chipped paint', 'shabby',
        'old fashioned', 'vintage', 'retro', 'fabric', 'microfiber', 'floral'];

    /** Flaws no cheap fix will save. */
    private const FATAL = ['particle board', 'particleboard', 'mdf', 'laminate', 'pressboard', 'broken', 'cracked', 'water damage',
        'missing parts', 'missing piece', 'wobbly', 'peeling', 'bed bugs', 'mold', 'smoke damage', 'pet urine', 'ripped', 'torn', 'sagging'];

    /** Already great, so less to gain. */
    private const PRISTINE = ['like new', 'brand new', 'new in box', 'never used', 'excellent condition', 'mint'];

    /** @return array{score:int, ideas:array<int, array{idea:string, cost:string}>} */
    public function advise(string $text, WishlistItem $item): array
    {
        $text = mb_strtolower($text);
        $has = fn (string $w) => (bool) preg_match('/(?<![a-z])'.preg_quote($w, '/').'/', $text);
        $count = fn (array $words) => count(array_filter($words, $has));

        $kinds = $this->kinds($text, $item->slug);
        $ideas = collect($kinds)->flatMap(fn ($k) => self::IDEAS[$k] ?? [])
            ->unique(fn ($i) => implode(' ', array_slice(explode(' ', $i[0]), 0, 1)))->take(4)->map(fn ($i) => ['idea' => $i[0], 'cost' => $i[1]])->values()->all();

        $bones = $count(self::BONES);
        $fixable = $count(self::FIXABLE);
        $fatal = $count(self::FATAL);
        $pristine = $count(self::PRISTINE);

        // Electronics and flooring don't really "upgrade".
        $base = array_intersect($kinds, ['electronics', 'rug']) ? 3 : 5;
        $score = $base + min($bones, 2) * 1.5 + min($fixable, 3) - min($fatal, 2) * 2.5 - min($pristine, 1) * 2;

        return ['score' => (int) max(0, min(10, round($score))), 'ideas' => $ideas];
    }

    /** What kind of piece this is, for picking ideas. */
    private function kinds(string $text, string $slug): array
    {
        $woody = (bool) preg_match('/\b(wood|oak|walnut|maple|cherry|pine|teak|mahogany|amish|veneer)\b/', $text);
        $painted = (bool) preg_match('/\b(painted|white|pine|honey oak|golden oak|laminate)\b/', $text);
        $metal = (bool) preg_match('/\b(metal|steel|iron)\b/', $text);

        $kinds = match ($slug) {
            'sofa' => ['sofa'],
            'bunk-bed', 'guest-bed' => ['bunk', $metal ? 'metal' : 'wood'],
            'kids-dresser', 'primary-dresser' => [$painted && ! preg_match('/solid|dovetail/', $text) ? 'paint' : 'wood', 'paint'],
            'dining', 'coffee-tv', 'kids-desk', 'office' => ['table', $metal ? 'metal' : 'wood', 'chair'],
            'stools' => ['chair', 'metal'],
            'lamps' => ['lamp'],
            'cubbies', 'toy-storage' => ['storage', $woody ? 'wood' : 'paint'],
            'projector', 'speakers' => ['electronics'],
            'gym-mirror' => ['mirror'],
            'gym-rack' => ['metal'],
            'meditation', 'basement-flooring' => ['rug'],
            default => [$metal ? 'metal' : 'wood'],
        };
        if ($slug === 'office' && preg_match('/\bchair\b/', $text)) {
            array_unshift($kinds, 'chair');
        }

        return array_values(array_unique($kinds));
    }
}
