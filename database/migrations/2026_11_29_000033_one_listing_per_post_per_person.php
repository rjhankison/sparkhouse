<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One row per Craigslist post per person (shopper_id + external_id), like account + external id.
 * Before, the key was wishlist item + post, so one post could show up once for each item it matched
 * (a "sofa and loveseat" under both). Duplicates are merged into the one most worth keeping: the one
 * already decided on (bought, kept, parked, passed), then contacted, then the highest score.
 * shopper_id is the wishlist item's user_id, 0 for Rich.
 */
return new class extends Migration
{
    private const RANK = ['bought' => 0, 'interested' => 1, 'later' => 2, 'dismissed' => 3, 'new' => 4, 'rejected' => 5];

    public function up(): void
    {
        Schema::table('listings', function (Blueprint $t) {
            $t->unsignedBigInteger('shopper_id')->default(0)->after('wishlist_item_id');
        });
        DB::statement('UPDATE listings SET shopper_id = COALESCE((SELECT user_id FROM wishlist_items WHERE wishlist_items.id = listings.wishlist_item_id), 0)');

        $groups = DB::table('listings')->select('shopper_id', 'external_id')
            ->groupBy('shopper_id', 'external_id')->havingRaw('COUNT(*) > 1')->get();
        foreach ($groups as $g) {
            $rows = DB::table('listings')->where('shopper_id', $g->shopper_id)->where('external_id', $g->external_id)->get()
                ->sortBy(fn ($r) => [self::RANK[$r->status] ?? 9, $r->contacted_at ? 0 : 1, -(int) $r->score, $r->id])->values();
            $keep = $rows->first();
            $drop = $rows->slice(1)->pluck('id')->all();
            // Keep everything that points at the duplicates: swipes, chats, examples, picks, finds.
            DB::table('listing_feedback')->whereIn('listing_id', $drop)->update(['listing_id' => $keep->id]);
            DB::table('listing_chats')->whereIn('listing_id', $drop)->update(['listing_id' => $keep->id]);
            DB::table('wishlist_examples')->whereIn('listing_id', $drop)->update(['listing_id' => $keep->id]);
            DB::table('finds')->whereIn('listing_id', $drop)->update(['listing_id' => $keep->id]);
            DB::table('pieces')->whereIn('selected_listing_id', $drop)->update(['selected_listing_id' => $keep->id]);
            // The earliest sighting and any "already told them" stay with the one kept.
            DB::table('listings')->where('id', $keep->id)->update([
                'first_seen_at' => $rows->min('first_seen_at'),
                'notified_at' => $keep->notified_at ?? $rows->pluck('notified_at')->filter()->min(),
                'contacted_at' => $keep->contacted_at ?? $rows->pluck('contacted_at')->filter()->min(),
            ]);
            DB::table('listings')->whereIn('id', $drop)->delete();
        }

        // Reposts already in the queue (new post id, same title and price as one they've seen): filter them out.
        $seen = [];
        foreach (DB::table('listings')->where('source', 'craigslist')->where('status', '!=', 'rejected')->orderBy('first_seen_at')->orderBy('id')->get() as $r) {
            $key = $r->shopper_id.'|'.mb_strtolower($r->title).'|'.$r->price;
            if (isset($seen[$key]) && $r->status === 'new' && ! $r->decided_at) {
                DB::table('listings')->where('id', $r->id)->update(['status' => 'rejected', 'score' => -1, 'reasons' => json_encode(['repost of a listing already seen'])]);
            }
            $seen[$key] ??= true;
        }

        Schema::table('listings', function (Blueprint $t) {
            $t->dropUnique(['wishlist_item_id', 'external_id']);
            $t->unique(['shopper_id', 'external_id']);
        });
    }

    public function down(): void
    {
        Schema::table('listings', function (Blueprint $t) {
            $t->dropUnique(['shopper_id', 'external_id']);
            $t->unique(['wishlist_item_id', 'external_id']);
            $t->dropColumn('shopper_id');
        });
    }
};
