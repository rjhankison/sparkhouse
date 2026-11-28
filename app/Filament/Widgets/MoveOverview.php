<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Listings\ListingResource;
use App\Filament\Resources\MoveTasks\MoveTaskResource;
use App\Filament\Resources\WishlistItems\WishlistItemResource;
use App\Models\Listing;
use App\Models\MoveTask;
use App\Models\PollRun;
use App\Models\WishlistItem;
use Carbon\CarbonImmutable;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class MoveOverview extends StatsOverviewWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $tz = config('sparkhouse.timezone');
        $today = CarbonImmutable::now($tz)->startOfDay();
        $moveIn = CarbonImmutable::parse(config('sparkhouse.move_in'), $tz);
        $early = CarbonImmutable::parse(config('sparkhouse.early_access'), $tz);
        $days = (int) $today->diffInDays($moveIn, false);

        $tasks = MoveTask::count();
        $done = MoveTask::where('done', true)->count();
        $overdue = MoveTask::where('done', false)->whereDate('due_on', '<', $today)->count();

        $new = Listing::where('status', 'new')->where('score', '>=', config('sparkhouse.alert_score'))->count();
        $items = WishlistItem::count();
        $found = WishlistItem::whereNotNull('bought_at')->count();
        $last = PollRun::latest('id')->first();

        return [
            Stat::make('Move-in', $days > 0 ? "{$days} days" : ($days === 0 ? 'Today!' : 'Moved in'))
                ->description($today->lt($early) ? 'Early access '.$early->format('D M j') : 'Move-in '.$moveIn->format('D M j'))
                ->icon('heroicon-o-home'),
            Stat::make('Move plan', "{$done} of {$tasks} done")
                ->description($overdue ? "{$overdue} overdue" : 'On track')
                ->color($overdue ? 'danger' : 'success')
                ->url(MoveTaskResource::getUrl()),
            Stat::make('New matches', (string) $new)
                ->description($last ? 'Last search '.$last->started_at->setTimezone($tz)->diffForHumans().($last->blocked ? ' (partly blocked)' : '') : 'No searches yet')
                ->color($last?->blocked ? 'warning' : 'primary')
                ->url(ListingResource::getUrl()),
            Stat::make('Wishlist', "{$found} of {$items} found")
                ->description('Bunk bed, cubbies, basement and more')
                ->url(WishlistItemResource::getUrl()),
        ];
    }
}
