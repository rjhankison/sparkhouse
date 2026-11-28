<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Reference pieces Rich likes (a store product or a match): their look and size guide the thrift search. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('wishlist_examples', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wishlist_item_id')->constrained()->cascadeOnDelete();
            $table->foreignId('listing_id')->nullable()->constrained()->nullOnDelete();
            $table->string('source')->default('link'); // link | match
            $table->string('url', 2048)->nullable();
            $table->string('store')->nullable();
            $table->string('title');
            $table->string('image_url', 2048)->nullable();
            $table->unsignedInteger('price')->nullable();
            $table->unsignedInteger('width_in')->nullable();
            $table->unsignedInteger('depth_in')->nullable();
            $table->unsignedInteger('height_in')->nullable();
            $table->json('words')->nullable(); // colors, materials, style words to look for
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wishlist_examples');
    }
};
