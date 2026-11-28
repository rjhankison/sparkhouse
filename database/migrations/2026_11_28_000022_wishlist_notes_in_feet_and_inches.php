<?php

use App\Models\WishlistItem;
use App\Support\Dim;
use Illuminate\Database\Migrations\Migration;

/** Rich reads sizes in feet and inches: rewrite wishlist notes like "100-108 in" as 8'4"-9' (100-108"). */
return new class extends Migration
{
    public function up(): void
    {
        foreach (WishlistItem::whereNotNull('notes')->get() as $w) {
            $new = Dim::rewrite($w->notes);
            if ($new !== $w->notes) {
                $w->update(['notes' => $new]);
            }
        }
    }

    public function down(): void {}
};
