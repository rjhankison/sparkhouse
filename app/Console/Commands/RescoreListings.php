<?php

namespace App\Console\Commands;

use App\Services\Rescorer;
use Illuminate\Console\Command;

class RescoreListings extends Command
{
    protected $signature = 'sparkhouse:rescore';

    protected $description = 'Re-score saved listings and refresh room suggestions after changing the wishlist or scoring rules (no alerts are sent)';

    public function handle(Rescorer $rescorer): int
    {
        $r = $rescorer->run();
        $this->info("Re-scored listings: {$r['changed']} changed, {$r['reposts']} reposts hidden.");

        return self::SUCCESS;
    }
}
