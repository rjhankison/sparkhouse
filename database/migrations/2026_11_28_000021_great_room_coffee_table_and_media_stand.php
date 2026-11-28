<?php

use App\Models\Room;
use App\Models\WishlistItem;
use Illuminate\Database\Migrations\Migration;

/** Great Room revision: GR.2 coffee table is back, GR.3 is the media stand, speakers are dropped. */
return new class extends Migration
{
    public function up(): void
    {
        $great = Room::where('name', 'Great Room')->value('id');
        if (! $great) {
            return; // Fresh install: the seeder has the current list.
        }
        $seed = collect(json_decode(file_get_contents(database_path('seeders/data/wishlist.json')), true)['items'])->keyBy('id');

        $m = $seed['coffee-tv'];
        WishlistItem::where('slug', 'coffee-tv')->update([
            'name' => $m['name'], 'queries' => json_encode($m['queries']), 'must_any' => json_encode($m['must_any']),
            'max_price' => $m['max_price'], 'notes' => $m['notes'], 'max_length_in' => $m['max_length_in'], 'max_width_in' => $m['max_width_in'],
        ]);

        $c = $seed['coffee-table'];
        WishlistItem::firstOrCreate(['slug' => 'coffee-table'], [
            'name' => $c['name'], 'area' => $c['room'], 'room_id' => $great, 'is_guess' => false, 'priority' => $c['priority'],
            'max_price' => $c['max_price'], 'queries' => $c['queries'], 'must_any' => $c['must_any'], 'exclude' => $c['exclude'],
            'boost' => $c['boost'], 'notes' => $c['notes'], 'max_length_in' => $c['max_length_in'], 'max_width_in' => $c['max_width_in'],
            'quality_matters' => true,
        ]);

        if ($speakers = WishlistItem::where('slug', 'speakers')->first()) {
            $speakers->listings()->whereIn('status', ['new', 'later'])->update(['status' => 'rejected']);
            $speakers->update(['active' => false, 'notes' => trim('Dropped from the Great Room plan. '.$speakers->notes)]);
        }
    }

    public function down(): void {}
};
