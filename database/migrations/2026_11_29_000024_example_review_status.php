<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Design-book examples arrive as suggestions; Rich keeps or skips each. Only kept ones guide matching and show on the room. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('wishlist_examples', function (Blueprint $table) {
            // Everything saved so far was chosen by Rich (links, matches, picks), so it's kept.
            $table->string('status')->default('kept')->after('source')->index(); // suggested | kept | skipped
        });
    }

    public function down(): void
    {
        Schema::table('wishlist_examples', function (Blueprint $table) {
            $table->dropIndex(['status']);
            $table->dropColumn('status');
        });
    }
};
