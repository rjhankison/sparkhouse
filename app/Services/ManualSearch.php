<?php

namespace App\Services;

use App\Models\PollRun;
use App\Models\WishlistItem;
use Illuminate\Support\Facades\Cache;

/** Starts searches from the UI: one item runs right away, a full search runs in the background. */
class ManualSearch
{
    public const LOCK = 'sparkhouse:manual-search-running';

    public function runOne(WishlistItem $item): PollRun
    {
        set_time_limit(300);

        return app(ListingPoller::class)->run(onlyItemIds: [$item->id]);
    }

    /** Returns false if a full search is already running. A friend's "everything" is just their own items. */
    public function startAll(?int $userId = null): bool
    {
        if (Cache::has(self::LOCK)) {
            return false;
        }
        Cache::put(self::LOCK, now()->toIso8601String(), now()->addMinutes(20));
        $cmd = escapeshellarg(PHP_BINARY).' '.escapeshellarg(base_path('artisan')).' sparkhouse:poll --release-lock'.($userId ? ' --user='.(int) $userId : '');
        exec('nohup '.$cmd.' > '.escapeshellarg(storage_path('logs/manual-search.log')).' 2>&1 &');

        return true;
    }

    public function isRunning(): bool
    {
        return Cache::has(self::LOCK);
    }
}
