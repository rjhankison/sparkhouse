<?php

use App\Models\WishlistItem;
use Illuminate\Database\Migrations\Migration;

/** Rich picked an L sectional for the Great Room. */
return new class extends Migration
{
    public function up(): void
    {
        $seed = collect(json_decode(file_get_contents(database_path('seeders/data/wishlist.json')), true)['items'])->keyBy('id')['sofa'];
        WishlistItem::where('slug', 'sofa')->update([
            'name' => $seed['name'], 'queries' => json_encode($seed['queries']), 'must_any' => json_encode($seed['must_any']),
            'max_price' => $seed['max_price'], 'notes' => $seed['notes'], 'is_guess' => false,
        ]);
    }

    public function down(): void {}
};
