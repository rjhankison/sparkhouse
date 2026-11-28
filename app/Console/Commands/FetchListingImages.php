<?php

namespace App\Console\Commands;

use App\Models\Listing;
use App\Services\Craigslist;
use Illuminate\Console\Command;
use Throwable;

class FetchListingImages extends Command
{
    protected $signature = 'sparkhouse:fetch-images {--limit=150}';

    protected $description = 'Fill in every photo (and the description) for open matches found before all photos were collected';

    public function handle(Craigslist $craigslist): int
    {
        $delay = (float) config('sparkhouse.craigslist.delay_seconds');
        $todo = Listing::whereIn('status', ['new', 'interested', 'later'])->whereNull('images')
            ->where('score', '>=', config('sparkhouse.alert_score') - 2)
            ->orderByDesc('score')->limit((int) $this->option('limit'))->get();
        $found = 0;
        foreach ($todo as $l) {
            try {
                $p = $craigslist->fetchPosting($l->url);
                $l->update(['image_url' => $l->image_url ?: $p['image'], 'images' => $p['images'], 'body' => $l->body ?: $p['body']]);
                $found += count($p['images']);
            } catch (Throwable $e) {
                $this->warn("{$l->title}: {$e->getMessage()}");
            }
            usleep((int) ($delay * 1_000_000));
        }
        $this->info("Checked {$todo->count()} matches, found {$found} photos.");

        return self::SUCCESS;
    }
}
