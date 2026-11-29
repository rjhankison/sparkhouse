<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The actual piece Rich chose for a code: a match, a family find, or something he owns (photo + note). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pieces', function (Blueprint $table) {
            $table->foreignId('selected_listing_id')->nullable()->constrained('listings')->nullOnDelete();
            $table->foreignId('selected_find_id')->nullable()->constrained('finds')->nullOnDelete();
            $table->string('selected_title')->nullable();
            $table->string('selected_url', 2048)->nullable();
            $table->unsignedInteger('selected_price')->nullable();
            $table->json('selected_photos')->nullable(); // public-disk paths or full URLs
            $table->text('selected_note')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pieces', function (Blueprint $table) {
            $table->dropConstrainedForeignId('selected_listing_id');
            $table->dropConstrainedForeignId('selected_find_id');
            $table->dropColumn(['selected_title', 'selected_url', 'selected_price', 'selected_photos', 'selected_note']);
        });
    }
};
