<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The design book's placement note for each code ("Softens the line from the front door to the sofa"). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pieces', function (Blueprint $table) {
            $table->text('note')->nullable()->after('look_for');
        });
    }

    public function down(): void
    {
        Schema::table('pieces', fn (Blueprint $table) => $table->dropColumn('note'));
    }
};
