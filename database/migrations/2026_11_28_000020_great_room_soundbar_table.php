<?php

use App\Models\WishlistItem;
use Illuminate\Database\Migrations\Migration;

/** Great Room revision: the sofa divider is dropped and the coffee table / TV stand becomes a soundbar table (GR.2). */
return new class extends Migration
{
    public function up(): void
    {
        if ($divider = WishlistItem::where('slug', 'sofa-divider')->first()) {
            // Archived, not deleted, so swipe history stays.
            $divider->listings()->whereIn('status', ['new', 'later'])->update(['status' => 'rejected']);
            $divider->update(['active' => false, 'notes' => trim('Dropped from the Great Room plan. '.$divider->notes)]);
        }
        $seed = collect(json_decode(file_get_contents(database_path('seeders/data/wishlist.json')), true)['items'])->keyBy('id')['coffee-tv'];
        WishlistItem::where('slug', 'coffee-tv')->update([
            'name' => $seed['name'], 'is_guess' => false, 'priority' => $seed['priority'], 'max_price' => $seed['max_price'],
            'queries' => json_encode($seed['queries']), 'must_any' => json_encode($seed['must_any']), 'boost' => json_encode($seed['boost']),
            'notes' => $seed['notes'], 'max_length_in' => $seed['max_length_in'], 'max_width_in' => $seed['max_width_in'],
        ]);
    }

    public function down(): void {}
};
