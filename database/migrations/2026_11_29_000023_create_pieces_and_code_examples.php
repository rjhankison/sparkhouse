<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Pieces are the numbered spots on the room plans (GR.1, B2.3...): what each room needs.
 * Wishlist items are tied to one or more pieces, and examples are tied to a piece's code,
 * with or without a wishlist item (a Pinterest look for a plant nobody is shopping for yet).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pieces', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code')->unique();
            $table->string('name');
            $table->json('parts')->nullable(); // [{name, size, w, d}] when one code has several parts (both runs of the L sectional)
            $table->string('size')->nullable();
            $table->unsignedInteger('width_in')->nullable();
            $table->unsignedInteger('depth_in')->nullable();
            $table->text('look_for')->nullable();
            $table->unsignedInteger('budget')->nullable();
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('piece_wishlist_item', function (Blueprint $table) {
            $table->foreignId('piece_id')->constrained()->cascadeOnDelete();
            $table->foreignId('wishlist_item_id')->constrained()->cascadeOnDelete();
            $table->boolean('from_design')->default(true); // false: Rich linked it by hand, kept on re-import
            $table->primary(['piece_id', 'wishlist_item_id']);
        });

        Schema::table('wishlist_examples', function (Blueprint $table) {
            $table->foreignId('wishlist_item_id')->nullable()->change();
            $table->foreignId('piece_id')->nullable()->after('wishlist_item_id')->constrained()->nullOnDelete();
            $table->string('code')->nullable()->after('piece_id')->index();
            $table->string('design_id')->nullable()->unique()->after('code');
            $table->json('images')->nullable()->after('image_url');
        });

        // Existing examples take their item's first code from the design book already imported.
        $path = storage_path('app/design/spark-design.json');
        $design = is_file($path) ? json_decode(file_get_contents($path), true) : [];
        $codes = [];
        foreach (collect($design['rooms'] ?? [])->flatMap(fn ($r) => array_merge($r['items'] ?? [], $r['extras'] ?? []))->push($design['entry'] ?? []) as $i) {
            if (! empty($i['wishlist_id']) && ! empty($i['code'])) {
                $codes[$i['wishlist_id']] ??= $i['code'];
            }
        }
        foreach (DB::table('wishlist_examples')->join('wishlist_items', 'wishlist_items.id', '=', 'wishlist_examples.wishlist_item_id')
            ->select('wishlist_examples.id', 'wishlist_items.slug')->get() as $row) {
            if (isset($codes[$row->slug])) {
                DB::table('wishlist_examples')->where('id', $row->id)->update(['code' => $codes[$row->slug]]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('wishlist_examples', function (Blueprint $table) {
            $table->dropConstrainedForeignId('piece_id');
            $table->dropUnique(['design_id']);
            $table->dropIndex(['code']);
            $table->dropColumn(['code', 'design_id', 'images']);
        });
        Schema::dropIfExists('piece_wishlist_item');
        Schema::dropIfExists('pieces');
    }
};
