<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Friends can use Sparkhouse for their own search: each has a wishlist, matches, swipes and taste of
 * their own, searched in their own area. Rich's account is the owner: wishlist items with no user are his.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_owner')->default(false);
            $table->string('postal', 10)->nullable();
            $table->string('craigslist_site')->nullable(); // https://milwaukee.craigslist.org
            $table->string('area_label')->nullable();      // "Milwaukee, Wisconsin"
            $table->unsignedSmallInteger('radius_miles')->nullable();
            $table->boolean('tall')->default(false);       // prefers tall-friendly seats and beds
            $table->json('style')->nullable();             // {styles:[...], positive:[...], negative:[...]}
            $table->timestamp('onboarded_at')->nullable();
            $table->timestamp('first_search_at')->nullable();
            $table->timestamp('welcome_due_at')->nullable();
            $table->timestamp('welcome_sent_at')->nullable();
            $table->timestamp('digest_sent_at')->nullable();
            $table->foreignId('invite_id')->nullable();
        });
        // Everyone already here is Rich's household.
        DB::table('users')->update(['is_owner' => true]);

        Schema::table('wishlist_items', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained()->cascadeOnDelete(); // null: Rich's
            $table->string('kind')->nullable()->after('slug'); // template it came from: sofa, dresser...
            $table->string('category')->default('furniture'); // furniture | clothing (later: sizes as labels, eBay)
            $table->unsignedInteger('max_height_in')->nullable(); // with max_length_in and max_width_in: the size that fits
        });

        Schema::create('invites', function (Blueprint $table) {
            $table->id();
            $table->string('token', 40)->unique();
            $table->string('label')->nullable();            // who it's for
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete(); // who signed up with it
            $table->timestamp('used_at')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invites');
        Schema::table('wishlist_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
            $table->dropColumn(['kind', 'category', 'max_height_in']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['is_owner', 'postal', 'craigslist_site', 'area_label', 'radius_miles', 'tall', 'style', 'onboarded_at',
                'first_search_at', 'welcome_due_at', 'welcome_sent_at', 'digest_sent_at', 'invite_id']);
        });
    }
};
