<?php

namespace App\Console\Commands;

use App\Models\Listing;
use App\Services\Ntfy;
use App\Support\PlanRooms;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

/**
 * One summary a day instead of a push per match: Rich gets a phone push with the day's new strong
 * matches; friends get their evening email (sparkhouse:friends --digest). The first-run and
 * first-matches messages still go out right away.
 */
class DailySummary extends Command
{
    protected $signature = 'sparkhouse:daily';

    protected $description = "Send the day's new matches: one push to Rich, one email to each friend";

    public function handle(Ntfy $ntfy): int
    {
        $base = rtrim(config('sparkhouse.public_url'), '/');
        $new = Listing::withoutGlobalScopes()->with('wishlistItem')
            ->whereHas('wishlistItem', fn ($q) => $q->withoutGlobalScopes()->whereNull('user_id')->where('active', true))
            ->where('status', 'new')->whereNull('decided_at')->whereNull('notified_at')
            ->where('score', '>=', (int) config('sparkhouse.alert_score'))
            ->orderByDesc('score')->orderByDesc('first_seen_at')->get()
            ->unique('external_id')
            // A listing that matched two items and was already announced under one of them isn't new.
            ->reject(fn (Listing $l) => Listing::withoutGlobalScopes()->where('external_id', $l->external_id)->whereNotNull('notified_at')->exists())
            ->values();

        if ($new->isNotEmpty()) {
            $n = $new->count();
            $lines = $new->take(6)->map(fn (Listing $l) => '- '.trim($l->priceLabel().' '.$l->title)
                .($l->suggested_room ? ' for '.PlanRooms::the($l->suggested_room) : ($l->wishlistItem ? ' ('.$l->wishlistItem->name.')' : ''))
                .($l->location ? ", {$l->location}" : ''));
            $more = $n > 6 ? "\n+".($n - 6).' more' : '';
            $ntfy->send("Today: {$n} new ".($n === 1 ? 'match' : 'matches').' to swipe', $lines->implode("\n").$more,
                click: $base.'/swipe', tags: 'couch_and_lamp', attach: $new->first()->image_url);
            Listing::withoutGlobalScopes()->whereIn('external_id', $new->pluck('external_id'))->whereNull('notified_at')->update(['notified_at' => now()]);
            $this->info("Rich: {$n} matches in today's push");
        } else {
            $this->line('Rich: nothing new today');
        }

        Artisan::call('sparkhouse:friends', ['--digest' => true]);
        $this->output->write(Artisan::output());

        return self::SUCCESS;
    }
}
