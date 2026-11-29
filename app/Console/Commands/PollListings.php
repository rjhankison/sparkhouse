<?php

namespace App\Console\Commands;

use App\Services\ListingPoller;
use Illuminate\Console\Command;

class PollListings extends Command
{
    protected $signature = 'sparkhouse:poll
        {--dry : Search and print matches without saving or notifying}
        {--item=* : Only search these wishlist items (slug or id)}
        {--release-lock : Clear the manual-search flag when done}
        {--user= : Only search this friend\'s items (user id)}';

    protected $description = 'Search Craigslist for wishlist items and push good new matches to ntfy';

    public function handle(ListingPoller $poller): int
    {
        $ids = null;
        if ($only = $this->option('item')) {
            $ids = \App\Models\WishlistItem::whereIn('slug', $only)->orWhereIn('id', array_filter($only, 'is_numeric'))->pluck('id')->all();
            if (! $ids) {
                $this->error('No wishlist item matches '.implode(', ', $only));

                return self::FAILURE;
            }
        }
        try {
            $poller->run((bool) $this->option('dry'), fn (string $line) => $this->line($line), $ids, $this->option('user') ? (int) $this->option('user') : null);
        } finally {
            if ($this->option('release-lock')) {
                \Illuminate\Support\Facades\Cache::forget(\App\Services\ManualSearch::LOCK);
            }
        }

        return self::SUCCESS;
    }
}
