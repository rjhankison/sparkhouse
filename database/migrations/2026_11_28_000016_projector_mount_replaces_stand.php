<?php

use App\Models\Room;
use App\Models\WishlistItem;
use Illuminate\Database\Migrations\Migration;

/** Rich switched to a ceiling-mounted projector: the floor stand becomes a mount, and the projector needs a ceiling mode. */
return new class extends Migration
{
    public function up(): void
    {
        $great = Room::where('name', 'Great Room')->value('id');
        if (! $great) {
            return; // Fresh install: the seeder has the current list.
        }
        $seed = collect(json_decode(file_get_contents(database_path('seeders/data/wishlist.json')), true)['items'])->keyBy('id');
        $m = $seed['projector-mount'];
        $fields = [
            'slug' => 'projector-mount', 'name' => $m['name'], 'area' => $m['room'], 'room_id' => $great, 'is_guess' => false,
            'priority' => $m['priority'], 'max_price' => $m['max_price'], 'queries' => $m['queries'], 'must_any' => $m['must_any'],
            'exclude' => [], 'boost' => $m['boost'], 'notes' => $m['notes'], 'quality_matters' => true,
        ];

        if ($stand = WishlistItem::where('slug', 'projector-stand')->first()) {
            // Stand matches no longer fit the plan; take them out of the queue.
            $stand->listings()->whereIn('status', ['new', 'later'])->update(['status' => 'rejected']);
            $stand->update($fields);
        } elseif (! WishlistItem::where('slug', 'projector-mount')->exists()) {
            WishlistItem::create($fields);
        }

        $projector = WishlistItem::where('slug', 'projector')->first();
        if ($projector && ! str_contains((string) $projector->notes, 'Throw ratio')) {
            $projector->update(['notes' => trim($projector->notes.' Throw ratio range must cover about 1.5 (about 11 ft to an 87 in wide image). Zoom from 1.4 to 1.6 is ideal. Ceiling mode / image flip is required.')]);
        }
    }

    public function down(): void {}
};
