<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Friends-and-family thrifting: a private, revocable link to one room (no login), and the finds
 * people send through it. Finds wait for Rich's review before they become matches.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('share_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('room_id')->nullable()->constrained()->cascadeOnDelete(); // null: the whole house
            $table->string('token', 64)->unique();
            $table->string('label')->nullable(); // who it's for, e.g. "Sister"
            $table->boolean('show_budget')->default(false);
            $table->boolean('active')->default(true);
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });

        Schema::create('finds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('share_link_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('room_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('piece_id')->nullable()->constrained()->nullOnDelete();
            $table->string('code')->nullable();
            $table->string('from_name', 80)->nullable();
            $table->string('url', 2048)->nullable();
            $table->text('note')->nullable();
            $table->unsignedInteger('price')->nullable();
            $table->json('photos')->nullable(); // paths on the public disk
            $table->string('status')->default('pending')->index(); // pending | approved | dismissed
            $table->foreignId('listing_id')->nullable()->constrained()->nullOnDelete();
            $table->string('ip_hash', 64)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('finds');
        Schema::dropIfExists('share_links');
    }
};
