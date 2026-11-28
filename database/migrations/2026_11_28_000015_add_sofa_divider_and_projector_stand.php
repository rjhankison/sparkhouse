<?php

use App\Models\Room;
use App\Models\WishlistItem;
use Illuminate\Database\Migrations\Migration;

/** The reworked Great Room layout adds a shelf behind the sofa and a projector floor stand. Adds only missing items. */
return new class extends Migration
{
    public function up(): void
    {
        if (! Room::where('name', 'Great Room')->exists()) {
            return; // Fresh install: the seeder adds them.
        }
        $seed = json_decode(file_get_contents(database_path('seeders/data/wishlist.json')), true);
        foreach ($seed['items'] as $it) {
            if (! in_array($it['id'], ['sofa-divider', 'projector-stand'], true)) {
                continue;
            }
            WishlistItem::firstOrCreate(['slug' => $it['id']], [
                'name' => $it['name'], 'area' => $it['room'], 'room_id' => Room::where('name', $it['room_name'])->value('id'),
                'is_guess' => false, 'priority' => $it['priority'], 'max_price' => $it['max_price'],
                'queries' => $it['queries'], 'must_any' => $it['must_any'] ?? [], 'exclude' => $it['exclude'] ?? [],
                'boost' => $it['boost'] ?? [], 'quality_matters' => true, 'notes' => $it['notes'],
            ]);
        }
    }

    public function down(): void
    {
        WishlistItem::whereIn('slug', ['sofa-divider', 'projector-stand'])->doesntHave('listings')->delete();
    }
};
