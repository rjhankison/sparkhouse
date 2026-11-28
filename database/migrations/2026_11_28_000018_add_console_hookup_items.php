<?php

use App\Models\Room;
use App\Models\WishlistItem;
use Illuminate\Database\Migrations\Migration;

/** Hooking the Switch and other consoles to the ceiling projector: one long HDMI run and a switch. */
return new class extends Migration
{
    public function up(): void
    {
        $great = Room::where('name', 'Great Room')->value('id');
        if (! $great) {
            return; // Fresh install: the seeder has the current list.
        }
        $seed = collect(json_decode(file_get_contents(database_path('seeders/data/wishlist.json')), true)['items'])->keyBy('id');
        foreach (['hdmi-run', 'hdmi-switch'] as $slug) {
            $it = $seed[$slug];
            WishlistItem::firstOrCreate(['slug' => $slug], [
                'name' => $it['name'], 'area' => $it['room'], 'room_id' => $great, 'is_guess' => false, 'priority' => $it['priority'],
                'max_price' => $it['max_price'], 'queries' => $it['queries'], 'must_any' => $it['must_any'], 'exclude' => $it['exclude'],
                'boost' => $it['boost'], 'notes' => $it['notes'], 'craigslist_categories' => $it['craigslist_categories'], 'quality_matters' => true,
            ]);
        }
        if ($p = WishlistItem::where('slug', 'projector')->first()) {
            $p->update([
                'boost' => array_values(array_unique(array_merge($p->boost ?? [], ['game mode', 'low input lag', 'input lag', 'hdmi 2.0']))),
                'notes' => str_contains((string) $p->notes, 'input lag') ? $p->notes
                    : trim($p->notes.' For the Switch and consoles: a game mode with input lag under 20 ms and HDMI 2.0 or newer.'),
            ]);
        }
    }

    public function down(): void {}
};
