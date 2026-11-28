<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rooms', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('size')->nullable();
            $table->string('feel')->nullable();
            $table->json('ideas')->nullable();
            $table->unsignedInteger('width_in')->nullable();
            $table->unsignedInteger('length_in')->nullable();
            // Style guide slot, filled from the design mockups: notes, colours, materials, reference images.
            $table->longText('style_guide')->nullable();
            $table->json('palette')->nullable();
            $table->json('materials')->nullable();
            $table->json('style_images')->nullable();
            $table->boolean('is_guess')->default(false);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('wishlist_items', function (Blueprint $table) {
            $table->id();
            $table->string('slug')->unique();
            $table->string('name');
            $table->string('area')->nullable();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('is_guess')->default(false);
            $table->unsignedTinyInteger('priority')->default(2);
            $table->unsignedInteger('max_price')->nullable();
            $table->json('queries');
            $table->json('must_any')->nullable();
            $table->json('exclude')->nullable();
            $table->json('boost')->nullable();
            $table->json('craigslist_categories')->nullable();
            $table->unsignedInteger('min_weight_lbs')->nullable();
            $table->unsignedInteger('max_length_in')->nullable(); // longest side that fits its spot
            $table->unsignedInteger('max_width_in')->nullable();  // second side
            $table->boolean('quality_matters')->default(true);
            $table->text('notes')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamp('bought_at')->nullable();
            $table->timestamps();
        });

        Schema::create('listings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('wishlist_item_id')->constrained()->cascadeOnDelete();
            $table->string('source')->default('craigslist');
            $table->string('external_id');
            $table->string('url', 1000);
            $table->string('title');
            $table->unsignedInteger('price')->nullable();
            $table->string('location')->nullable();
            $table->integer('score')->default(0);
            $table->json('reasons')->nullable();
            $table->unsignedInteger('weight_limit_lbs')->nullable();
            $table->string('dimensions')->nullable();
            $table->string('status')->default('new'); // new, interested, dismissed, bought, rejected
            $table->timestamp('notified_at')->nullable();
            $table->timestamp('first_seen_at');
            $table->timestamp('last_seen_at');
            $table->timestamps();
            $table->unique(['wishlist_item_id', 'external_id']);
            $table->index(['status', 'score']);
        });

        Schema::create('move_tasks', function (Blueprint $table) {
            $table->id();
            $table->string('phase');
            $table->date('due_on')->nullable();
            $table->text('title');
            $table->boolean('is_guess')->default(false);
            $table->boolean('done')->default(false);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('grocery_items', function (Blueprint $table) {
            $table->id();
            $table->string('section');
            $table->string('name');
            $table->boolean('got')->default(false);
            $table->boolean('is_guess')->default(true);
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
        });

        Schema::create('poll_runs', function (Blueprint $table) {
            $table->id();
            $table->timestamp('started_at');
            $table->timestamp('finished_at')->nullable();
            $table->unsignedInteger('searches')->default(0);
            $table->unsignedInteger('parsed')->default(0);
            $table->unsignedInteger('new_matches')->default(0);
            $table->string('blocked')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['poll_runs', 'grocery_items', 'move_tasks', 'listings', 'wishlist_items', 'rooms'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
