<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** A plan code on hold, from the design book's "deferred" (e.g. "Kids choose (theme and decor on hold)"). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pieces', function (Blueprint $t) {
            $t->string('deferred')->nullable()->after('status');
        });
    }

    public function down(): void
    {
        Schema::table('pieces', function (Blueprint $t) {
            $t->dropColumn('deferred');
        });
    }
};
