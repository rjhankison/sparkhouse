<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('listings', function (Blueprint $t) {
            $t->json('fit')->nullable();
            $t->timestamp('decided_at')->nullable();
        });
        Schema::create('listing_feedback', function (Blueprint $t) {
            $t->id();
            $t->foreignId('listing_id')->constrained()->cascadeOnDelete();
            $t->string('verdict'); // keep | decline
            $t->json('reasons')->nullable();
            $t->text('note')->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('listing_feedback');
        Schema::table('listings', fn (Blueprint $t) => $t->dropColumn(['fit', 'decided_at']));
    }
};
