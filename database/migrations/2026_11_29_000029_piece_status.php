<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Rich marks each code as still needed, selected (found it) or no longer needed. Re-imports never change it. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pieces', function (Blueprint $table) {
            $table->string('status')->default('needed'); // needed | selected | not_needed
            $table->timestamp('status_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pieces', fn (Blueprint $table) => $table->dropColumn(['status', 'status_at']));
    }
};
