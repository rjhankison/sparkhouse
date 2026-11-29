<?php

namespace App\Console\Commands;

use App\Models\Listing;
use App\Services\Craigslist;
use App\Services\Rescorer;
use Illuminate\Console\Command;
use Throwable;

class FetchListingDetails extends Command
{
    protected $signature = 'sparkhouse:fetch-details {--limit=150}';

    protected $description = 'Fill in Craigslist details (condition, make, model, size) for open matches found before they were collected, then re-score';

    public function handle(Craigslist $craigslist): int
    {
        $delay = (float) config('sparkhouse.craigslist.delay_seconds');
        $todo = Listing::withoutGlobalScopes()->whereIn('status', ['new', 'interested', 'later'])->whereNull('details')
            ->where('url', 'like', '%craigslist.org%')
            ->where('score', '>=', config('sparkhouse.alert_score') - 2)
            ->orderByDesc('score')->limit((int) $this->option('limit'))->get();
        $found = 0;
        foreach ($todo as $l) {
            try {
                $p = $craigslist->fetchPosting($l->url);
                $l->update(['details' => $p['details'], 'body' => $l->body ?: $p['body']]);
                $found += $p['details'] ? 1 : 0;
            } catch (Throwable $e) {
                $this->warn("{$l->title}: {$e->getMessage()}");
            }
            usleep((int) ($delay * 1_000_000));
        }
        if ($todo->isNotEmpty()) {
            app(Rescorer::class)->run();
        }
        $this->info("Checked {$todo->count()} matches, {$found} had details, and re-scored them.");

        return self::SUCCESS;
    }
}
