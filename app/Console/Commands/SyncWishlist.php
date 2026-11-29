<?php

namespace App\Console\Commands;

use App\Models\Room;
use App\Models\WishlistItem;
use Illuminate\Console\Command;

/** Adds wishlist items that are new in the seed list. Never changes or removes items already there (Rich may have edited them). */
class SyncWishlist extends Command
{
    protected $signature = 'sparkhouse:sync-wishlist';

    protected $description = 'Add new wishlist items from database/seeders/data/wishlist.json without touching existing ones';

    public function handle(): int
    {
        $seed = json_decode(file_get_contents(database_path('seeders/data/wishlist.json')), true);
        $added = [];
        foreach ($seed['items'] as $it) {
            if (WishlistItem::where('slug', $it['id'])->exists()) {
                continue;
            }
            WishlistItem::create([
                'slug' => $it['id'], 'name' => $it['name'], 'area' => $it['room'] ?? null,
                'room_id' => isset($it['room_name']) ? Room::where('name', $it['room_name'])->value('id') : null,
                'is_guess' => ($it['source'] ?? 'guess') !== 'rich', 'priority' => $it['priority'] ?? 2, 'max_price' => $it['max_price'] ?? null,
                'queries' => $it['queries'], 'must_any' => $it['must_any'] ?? [], 'exclude' => $it['exclude'] ?? [], 'boost' => $it['boost'] ?? [], 'avoid' => $it['avoid'] ?? null,
                'craigslist_categories' => $it['craigslist_categories'] ?? null, 'min_weight_lbs' => $it['min_weight_lbs'] ?? null,
                'max_length_in' => $it['max_length_in'] ?? null, 'max_width_in' => $it['max_width_in'] ?? null,
                'quality_matters' => $it['quality_matters'] ?? true, 'notes' => $it['notes'] ?? null,
            ]);
            $added[] = $it['id'];
        }
        $this->info($added ? 'Added: '.implode(', ', $added) : 'Nothing new.');

        return self::SUCCESS;
    }
}
