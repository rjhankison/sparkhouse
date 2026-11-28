<?php

namespace App\Console\Commands;

use App\Models\Listing;
use App\Services\Craigslist;
use Illuminate\Console\Command;
use Throwable;

class FetchListingImages extends Command
{
    protected $signature = 'sparkhouse:fetch-images {--limit=150}';

    protected $description = 'Fill in photos (and descriptions) for saved matches that were found before photos were collected';

    public function handle(Craigslist $craigslist): int
    {
        $delay = (float) config('sparkhouse.craigslist.delay_seconds');
        $todo = Listing::whereIn('status', ['new', 'interested'])->whereNull('image_url')
            ->where('score', '>=', config('sparkhouse.alert_score') - 2)
            ->orderByDesc('score')->limit((int) $this->option('limit'))->get();
        $found = 0;
        foreach ($todo as $l) {
            try {
                $p = $craigslist->fetchPosting($l->url);
                $l->update(['image_url' => $p['image'], 'body' => $l->body ?: $p['body']]);
                $found += $p['image'] ? 1 : 0;
            } catch (Throwable $e) {
                $this->warn("{$l->title}: {$e->getMessage()}");
            }
            usleep((int) ($delay * 1_000_000));
        }
        $this->info("Checked {$todo->count()} matches, found {$found} photos.");

        return self::SUCCESS;
    }
}
