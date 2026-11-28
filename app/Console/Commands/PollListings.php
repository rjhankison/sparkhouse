<?php

namespace App\Console\Commands;

use App\Services\ListingPoller;
use Illuminate\Console\Command;

class PollListings extends Command
{
    protected $signature = 'sparkhouse:poll {--dry : Search and print matches without saving or notifying}';

    protected $description = 'Search Craigslist for wishlist items and push good new matches to ntfy';

    public function handle(ListingPoller $poller): int
    {
        $poller->run((bool) $this->option('dry'), fn (string $line) => $this->line($line));

        return self::SUCCESS;
    }
}
