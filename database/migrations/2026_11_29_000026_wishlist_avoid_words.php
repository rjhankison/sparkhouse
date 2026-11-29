<?php

use App\Models\WishlistItem;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Words that push a match down without ruling it out, and cancel any style or quality bonus
 * they'd otherwise earn. First use: Rich doesn't want a leather sectional (Nov 29), fabric only.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wishlist_items', function (Blueprint $table) {
            $table->json('avoid')->nullable()->after('boost');
        });

        $seed = collect(json_decode(file_get_contents(database_path('seeders/data/wishlist.json')), true)['items'])->keyBy('id')['sofa'];
        if ($sofa = WishlistItem::where('slug', 'sofa')->first()) {
            $sofa->update(['queries' => $seed['queries'], 'boost' => $seed['boost'], 'avoid' => $seed['avoid'], 'notes' => $seed['notes']]);
        }
    }

    public function down(): void
    {
        Schema::table('wishlist_items', fn (Blueprint $table) => $table->dropColumn('avoid'));
    }
};
