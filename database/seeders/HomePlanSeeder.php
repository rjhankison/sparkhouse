<?php

namespace Database\Seeders;

use App\Models\GroceryItem;
use App\Models\MoveTask;
use App\Models\Room;
use App\Models\WishlistItem;
use Illuminate\Database\Seeder;

/** Loads the starting shopping list and home plan. Safe to re-run: it updates by name/slug. */
class HomePlanSeeder extends Seeder
{
    private const PHASE_DATES = [
        'Before Dec 2: set up' => '2026-12-01',
        'Dec 2 to 6: basement first' => '2026-12-06',
        "Dec 7 to 13: kids' spaces and pickups" => '2026-12-13',
        'Dec 14 to 16: make it feel like home' => '2026-12-16',
        'Dec 17: move-in day' => '2026-12-17',
    ];

    public function run(): void
    {
        $home = json_decode(file_get_contents(__DIR__.'/data/home.json'), true);
        $wish = json_decode(file_get_contents(__DIR__.'/data/wishlist.json'), true);

        foreach ($home['rooms'] as $i => $r) {
            Room::updateOrCreate(['name' => $r['name']], [
                'size' => $r['size'] ?? null,
                'feel' => $r['feel'] ?? null,
                'ideas' => $r['ideas'] ?? [],
                'width_in' => $r['width_in'] ?? null,
                'length_in' => $r['length_in'] ?? null,
                'is_guess' => $r['guess'] ?? false,
                'sort' => $i,
            ]);
        }

        foreach ($wish['items'] as $it) {
            WishlistItem::updateOrCreate(['slug' => $it['id']], [
                'name' => $it['name'],
                'area' => $it['room'] ?? null,
                'room_id' => isset($it['room_name']) ? Room::where('name', $it['room_name'])->value('id') : null,
                'is_guess' => ($it['source'] ?? 'guess') !== 'rich',
                'priority' => $it['priority'] ?? 2,
                'max_price' => $it['max_price'] ?? null,
                'queries' => $it['queries'],
                'must_any' => $it['must_any'] ?? [],
                'exclude' => $it['exclude'] ?? [],
                'boost' => $it['boost'] ?? [],
                'avoid' => $it['avoid'] ?? null,
                'craigslist_categories' => $it['craigslist_categories'] ?? null,
                'min_weight_lbs' => $it['min_weight_lbs'] ?? null,
                'max_length_in' => $it['max_length_in'] ?? null,
                'max_width_in' => $it['max_width_in'] ?? null,
                'quality_matters' => $it['quality_matters'] ?? true,
                'notes' => $it['notes'] ?? null,
            ]);
        }

        $sort = 0;
        foreach ($home['timeline'] as $phase) {
            foreach ($phase['tasks'] as $t) {
                MoveTask::firstOrCreate(['title' => $t['t']], [
                    'phase' => $phase['phase'],
                    'due_on' => self::PHASE_DATES[$phase['phase']] ?? null,
                    'is_guess' => $t['guess'] ?? false,
                    'done' => $t['done'] ?? false,
                    'sort' => $sort++,
                ]);
            }
        }

        $sort = 0;
        foreach ($home['groceries']['lists'] ?? [] as $section => $names) {
            foreach ($names as $n) {
                GroceryItem::firstOrCreate(['section' => $section, 'name' => $n], ['sort' => $sort++]);
            }
        }
    }
}
