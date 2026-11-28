<?php

use App\Support\PlanRooms;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Room names follow the floor plan on the House page: "Bedroom #2", not "Bedroom 2 (kids)".
 * "Kitchen and dining" becomes Kitchen plus a separate Dining; "Entry drop zone" becomes Laundry
 * (the drop zone sits in the back hall by it). Saved suggestions and fit notes are renamed too.
 */
return new class extends Migration
{
    public function up(): void
    {
        $now = now();
        $id = fn (string $name) => DB::table('rooms')->where('name', $name)->value('id');

        foreach (PlanRooms::LEGACY as $old => $new) {
            $oldId = $id($old);
            if (! $oldId) {
                continue;
            }
            if ($newId = $id($new)) {
                DB::table('wishlist_items')->where('room_id', $oldId)->update(['room_id' => $newId]);
                DB::table('rooms')->where('id', $oldId)->delete();
            } else {
                DB::table('rooms')->where('id', $oldId)->update(['name' => $new, 'updated_at' => $now]);
            }
        }

        // Plan sizes.
        foreach (PlanRooms::ROOMS as $name => $r) {
            if ($r['size'] && ($rid = $id($name))) {
                DB::table('rooms')->where('id', $rid)->update(['size' => $r['size'], 'width_in' => $r['w'], 'length_in' => $r['d'], 'is_guess' => false]);
            }
        }

        // Dining gets its own room, its own design images, and the dining table.
        if (($kitchen = DB::table('rooms')->where('name', 'Kitchen')->first()) && ! $id('Dining')) {
            $images = collect(json_decode($kitchen->style_images ?? '[]', true) ?: []);
            [$dining, $rest] = $images->partition(fn ($p) => str_contains(basename($p), 'dining'));
            $diningId = DB::table('rooms')->insertGetId([
                'name' => 'Dining', 'size' => PlanRooms::ROOMS['Dining']['size'], 'feel' => 'Family dinners',
                'width_in' => 154, 'length_in' => 120, 'is_guess' => false, 'ideas' => json_encode([]),
                'style_images' => json_encode($dining->values()->all()), 'sort' => $kitchen->sort, 'created_at' => $now, 'updated_at' => $now,
            ]);
            DB::table('rooms')->where('id', $kitchen->id)->update(['style_images' => json_encode($rest->values()->all())]);
            DB::table('wishlist_items')->where('slug', 'dining')->update(['room_id' => $diningId]);
        }

        // Listings: suggested room and the fit label and notes.
        $map = collect(PlanRooms::LEGACY)->sortByDesc(fn ($v, $k) => strlen($k));
        foreach (DB::table('listings')->select('id', 'suggested_room', 'suggestion', 'fit', 'wishlist_item_id')->get() as $l) {
            $swap = fn (?string $s) => $s === null ? null : $map->reduce(fn ($t, $new, $old) => str_replace($old, $new, $t), $s);
            $room = $l->suggested_room;
            if ($room === 'Kitchen and dining') {
                $slug = DB::table('wishlist_items')->where('id', $l->wishlist_item_id)->value('slug');
                $room = $slug === 'dining' ? 'Dining' : 'Kitchen';
            }
            DB::table('listings')->where('id', $l->id)->update([
                'suggested_room' => PlanRooms::canonical($room) ?? ($room === null ? null : $swap($room)),
                'suggestion' => $swap($l->suggestion),
                'fit' => $swap($l->fit),
            ]);
        }

        // Wishlist room labels from the seed list, which now uses plan names.
        $seed = json_decode(file_get_contents(database_path('seeders/data/wishlist.json')), true);
        foreach ($seed['items'] ?? [] as $it) {
            DB::table('wishlist_items')->where('slug', $it['id'])->update(['area' => $it['room'] ?? null]);
        }
    }

    public function down(): void
    {
        // Names only; nothing to undo safely.
    }
};
