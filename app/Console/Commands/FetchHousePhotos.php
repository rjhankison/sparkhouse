<?php

namespace App\Console\Commands;

use App\Services\HousePhotos;
use Illuminate\Console\Command;

class FetchHousePhotos extends Command
{
    protected $signature = 'sparkhouse:fetch-house-photos {--force : Download again even if already saved}';

    protected $description = 'Save the rental listing photos and floor plan locally and attach them to rooms';

    public function handle(HousePhotos $photos): int
    {
        $r = $photos->sync((bool) $this->option('force'));
        $this->info("Downloaded {$r['downloaded']}, already had {$r['skipped']}.");
        foreach ($r['failed'] as $f) {
            $this->warn("Failed: {$f}");
        }

        return $r['failed'] && ! $r['downloaded'] && ! $r['skipped'] ? self::FAILURE : self::SUCCESS;
    }
}
