<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inspirations', function (Blueprint $table) {
            $table->id();
            $table->string('room_key')->default('house'); // design-book room id, or "house"
            $table->string('title')->nullable();
            $table->text('why')->nullable();
            $table->string('pin_url', 1000)->nullable();
            $table->string('image_url', 1000)->nullable();
            $table->string('path')->nullable(); // local copy on the public disk
            $table->unsignedInteger('sort')->default(0);
            $table->timestamps();
            $table->unique(['room_key', 'image_url']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inspirations');
    }
};
