<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            // Ids from spark-design.json this room was built from, e.g. ["kitchen","dining"].
            $table->json('design_keys')->nullable()->after('name');
            // To-scale plans: [{title, width_in, depth_in, openings[], items[], notes[]}] in inches.
            $table->json('layouts')->nullable()->after('style_images');
        });
    }

    public function down(): void
    {
        Schema::table('rooms', function (Blueprint $table) {
            $table->dropColumn(['design_keys', 'layouts']);
        });
    }
};
