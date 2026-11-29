<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** The seller's number or relay email, pasted from Craigslist's Reply panel (never fetched: it's behind a captcha). */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('listings', function (Blueprint $t) {
            $t->string('seller_phone', 20)->nullable()->after('contacted_at');
            $t->string('seller_email')->nullable()->after('seller_phone');
        });
    }

    public function down(): void
    {
        Schema::table('listings', function (Blueprint $t) {
            $t->dropColumn(['seller_phone', 'seller_email']);
        });
    }
};
