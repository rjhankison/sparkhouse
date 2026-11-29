<?php

namespace App\Support;

/**
 * What a friend can pick in onboarding: common furniture to search for (with Craigslist search terms,
 * filters and a typical secondhand budget), and styles that set the words the style score looks for.
 */
class Catalog
{
    /**
     * kind => name, search terms, must mention one of, rule out, better if, typical budget, Craigslist sections.
     * Kinds sofa, stools, office and dining get tall-friendly checks for people who ask for them.
     */
    public const ITEMS = [
        'sofa' => ['name' => 'Sofa or sectional', 'queries' => ['sofa', 'sectional', 'couch'], 'must_any' => ['sofa', 'sectional', 'couch'], 'exclude' => ['sofa table', 'futon cover', 'slipcover', 'pillows only'], 'boost' => ['down', 'kiln dried', 'removable cushion', 'performance fabric'], 'budget' => 400],
        'loveseat' => ['name' => 'Loveseat', 'queries' => ['loveseat', 'love seat'], 'must_any' => ['loveseat', 'love seat', 'settee'], 'exclude' => ['cover'], 'boost' => ['kiln dried'], 'budget' => 250],
        'accent-chair' => ['name' => 'Accent or reading chair', 'queries' => ['accent chair', 'armchair', 'reading chair'], 'must_any' => ['chair', 'armchair'], 'exclude' => ['office chair', 'dining chair', 'high chair', 'car seat'], 'boost' => ['solid wood'], 'budget' => 150],
        'coffee-table' => ['name' => 'Coffee table', 'queries' => ['coffee table'], 'must_any' => ['coffee table', 'cocktail table'], 'exclude' => [], 'boost' => ['solid wood'], 'budget' => 120],
        'side-table' => ['name' => 'Side or end tables', 'queries' => ['end table', 'side table'], 'must_any' => ['end table', 'side table', 'accent table'], 'exclude' => [], 'boost' => ['solid wood', 'pair'], 'budget' => 60],
        'tv-stand' => ['name' => 'TV stand or media console', 'queries' => ['tv stand', 'media console', 'credenza'], 'must_any' => ['tv', 'media', 'console', 'credenza', 'entertainment'], 'exclude' => ['television for sale', 'smart tv'], 'boost' => ['solid wood'], 'budget' => 150],
        'bookshelf' => ['name' => 'Bookshelf', 'queries' => ['bookshelf', 'bookcase', 'shelving unit'], 'must_any' => ['book', 'shel'], 'exclude' => ['books for sale'], 'boost' => ['solid wood'], 'budget' => 100],
        'dining' => ['name' => 'Dining table and chairs', 'queries' => ['dining table', 'kitchen table', 'dining set'], 'must_any' => ['dining', 'kitchen table', 'table'], 'exclude' => ['coffee table', 'end table', 'side table'], 'boost' => ['solid wood', 'leaf', 'extendable'], 'budget' => 350],
        'stools' => ['name' => 'Counter or bar stools', 'queries' => ['counter stools', 'bar stools'], 'must_any' => ['stool'], 'exclude' => ['step stool'], 'boost' => ['set of', 'swivel'], 'budget' => 150],
        'bed-frame' => ['name' => 'Bed frame', 'queries' => ['bed frame', 'queen bed', 'king bed', 'platform bed'], 'must_any' => ['bed'], 'exclude' => ['mattress only', 'dog bed', 'cat bed', 'bed rail', 'truck bed', 'bedding'], 'boost' => ['solid wood', 'headboard'], 'budget' => 250],
        'dresser' => ['name' => 'Dresser', 'queries' => ['dresser', 'chest of drawers'], 'must_any' => ['dresser', 'drawer'], 'exclude' => [], 'boost' => ['dovetail', 'solid wood'], 'budget' => 200],
        'nightstand' => ['name' => 'Nightstands', 'queries' => ['nightstand', 'night stand', 'bedside table'], 'must_any' => ['nightstand', 'night stand', 'bedside'], 'exclude' => [], 'boost' => ['pair', 'solid wood'], 'budget' => 80],
        'desk' => ['name' => 'Desk', 'queries' => ['desk', 'writing desk', 'standing desk'], 'must_any' => ['desk'], 'exclude' => ['desk chair', 'desk lamp'], 'boost' => ['solid wood', 'adjustable'], 'budget' => 150],
        'office' => ['name' => 'Office chair', 'queries' => ['office chair', 'desk chair', 'ergonomic chair'], 'must_any' => ['chair'], 'exclude' => ['dining chair', 'high chair'], 'boost' => ['herman miller', 'steelcase', 'adjustable', 'lumbar'], 'budget' => 150],
        'rug' => ['name' => 'Area rug', 'queries' => ['area rug', 'rug 8x10', 'rug 5x8'], 'must_any' => ['rug'], 'exclude' => ['rug doctor', 'rug cleaner'], 'boost' => ['wool', 'hand knotted'], 'budget' => 150],
        'lamp' => ['name' => 'Floor or table lamps', 'queries' => ['floor lamp', 'table lamp'], 'must_any' => ['lamp'], 'exclude' => ['bulb only', 'heat lamp'], 'boost' => ['brass', 'vintage'], 'budget' => 60],
        'mirror' => ['name' => 'Mirror', 'queries' => ['floor mirror', 'wall mirror'], 'must_any' => ['mirror'], 'exclude' => ['car mirror', 'side mirror'], 'boost' => ['large', 'vintage'], 'budget' => 80],
        'outdoor' => ['name' => 'Patio furniture', 'queries' => ['patio set', 'patio furniture', 'outdoor furniture'], 'must_any' => ['patio', 'outdoor', 'deck'], 'exclude' => ['umbrella only', 'cover only'], 'boost' => ['teak', 'aluminum', 'cushions included'], 'budget' => 250],
    ];

    /** style => label, one-line description, colors to show, words that fit, words that clash. */
    public const STYLES = [
        'mid_century' => ['label' => 'Mid-century modern', 'blurb' => 'Walnut and teak, tapered legs, clean lines', 'colors' => ['#8b5a2b', '#d9a441', '#2f4f4f', '#e8dcc8'],
            'positive' => ['mid century', 'mid-century', 'mcm', 'walnut', 'teak', 'tapered legs', 'danish', 'vintage', 'credenza', 'tufted'], 'negative' => ['ornate', 'victorian', 'shabby chic', 'glossy white']],
        'industrial' => ['label' => 'Warm industrial', 'blurb' => 'Black metal, rustic wood, leather', 'colors' => ['#1c1c1c', '#7a5230', '#a0522d', '#8a8f8c'],
            'positive' => ['industrial', 'black metal', 'iron', 'steel', 'reclaimed', 'rustic', 'leather', 'cognac', 'pipe', 'loft'], 'negative' => ['glam', 'pastel', 'ornate', 'white wicker', 'french provincial']],
        'farmhouse' => ['label' => 'Modern farmhouse', 'blurb' => 'White and wood, shiplap feel, cozy', 'colors' => ['#f4f1ea', '#b08d63', '#3a3a3a', '#9aa58d'],
            'positive' => ['farmhouse', 'rustic', 'distressed', 'barn', 'shiplap', 'trestle', 'white oak', 'reclaimed', 'cottage'], 'negative' => ['glam', 'high gloss', 'chrome', 'mirrored']],
        'scandinavian' => ['label' => 'Scandinavian', 'blurb' => 'Light wood, white, simple and calm', 'colors' => ['#f5f3ef', '#d8c3a5', '#9e9e9e', '#2e2e2e'],
            'positive' => ['scandinavian', 'danish', 'light wood', 'birch', 'white oak', 'ash', 'minimalist', 'linen', 'wool', 'ikea stockholm'], 'negative' => ['ornate', 'dark cherry', 'glam', 'tufted velvet']],
        'modern' => ['label' => 'Clean modern', 'blurb' => 'Simple shapes, neutral colors, little decoration', 'colors' => ['#ffffff', '#c8c8c8', '#4a4a4a', '#111111'],
            'positive' => ['modern', 'contemporary', 'minimalist', 'sleek', 'low profile', 'chrome', 'glass', 'gray', 'grey'], 'negative' => ['ornate', 'distressed', 'shabby chic', 'victorian', 'country']],
        'boho' => ['label' => 'Boho', 'blurb' => 'Rattan, plants, warm patterns, layered', 'colors' => ['#c97b4a', '#e6c79c', '#6b8f71', '#f2e8dc'],
            'positive' => ['boho', 'bohemian', 'rattan', 'wicker', 'cane', 'jute', 'macrame', 'kilim', 'moroccan', 'woven'], 'negative' => ['chrome', 'high gloss', 'glass top']],
        'traditional' => ['label' => 'Classic traditional', 'blurb' => 'Rich wood, rolled arms, timeless', 'colors' => ['#5c3a21', '#8b0000', '#d4af37', '#efe6d5'],
            'positive' => ['traditional', 'cherry', 'mahogany', 'rolled arm', 'claw foot', 'ethan allen', 'thomasville', 'stickley', 'solid wood', 'antique'], 'negative' => ['particle board', 'acrylic', 'neon']],
        'glam' => ['label' => 'Glam', 'blurb' => 'Velvet, brass and gold, mirrored', 'colors' => ['#d4af37', '#1f3a5f', '#f7e7ce', '#b76e79'],
            'positive' => ['velvet', 'brass', 'gold', 'mirrored', 'tufted', 'marble', 'crystal', 'channel tufted'], 'negative' => ['rustic', 'distressed', 'reclaimed', 'farmhouse']],
        'coastal' => ['label' => 'Coastal', 'blurb' => 'Light and airy, whites, blues, natural fiber', 'colors' => ['#ffffff', '#a7c7e7', '#e8d8c3', '#5b7f95'],
            'positive' => ['coastal', 'beach', 'white', 'whitewashed', 'driftwood', 'seagrass', 'rattan', 'linen', 'slipcovered'], 'negative' => ['dark wood', 'black metal', 'industrial', 'ornate']],
    ];

    /** Style words from the picked styles, plus colors or materials they named themselves. */
    public static function styleWords(array $styles, array $likes = [], array $avoid = []): array
    {
        $pos = collect($styles)->flatMap(fn ($k) => self::STYLES[$k]['positive'] ?? []);
        $neg = collect($styles)->flatMap(fn ($k) => self::STYLES[$k]['negative'] ?? []);
        $norm = fn ($c) => $c->map(fn ($w) => mb_strtolower(trim($w)))->filter()->unique()->values();
        $pos = $norm($pos->merge($likes));
        $neg = $norm($neg->merge($avoid))->reject(fn ($w) => $pos->contains($w))->values();

        return ['styles' => array_values($styles), 'likes' => array_values($likes), 'avoid' => array_values($avoid), 'positive' => $pos->all(), 'negative' => $neg->all()];
    }

    /** Budget scale for "Thrifty", "Middle", "Room to spend". */
    public const BUDGETS = ['thrifty' => 0.6, 'middle' => 1.0, 'more' => 1.6];
}
