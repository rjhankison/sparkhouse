<?php

namespace App\Filament\Actions;

use App\Models\WishlistItem;
use App\Services\ManualSearch;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;

/** "Search now" buttons shared by the dashboard, Matches and Wishlist pages. */
class SearchActions
{
    public static function all(): Action
    {
        return Action::make('searchAll')
            ->label('Search everything')
            ->icon('heroicon-m-arrow-path')
            ->requiresConfirmation()
            ->modalHeading('Search Craigslist for everything now?')
            ->modalDescription(fn () => \App\Models\User::viewerIsOwner()
                ? 'Runs in the background and takes a few minutes. New matches show up in Matches and as phone alerts.'
                : 'Runs in the background and takes a few minutes. New matches show up in Swipe and Matches.')
            ->action(function () {
                $u = \App\Models\User::viewer();
                $started = app(ManualSearch::class)->startAll($u && ! $u->isOwner() ? $u->id : null);
                Notification::make()
                    ->title($started ? 'Search started' : 'A search is already running')
                    ->body($started ? 'Refresh Matches in a few minutes.' : null)
                    ->{$started ? 'success' : 'warning'}()
                    ->send();
            });
    }

    public static function one(): Action
    {
        return Action::make('searchOne')
            ->label('Search one item')
            ->icon('heroicon-m-magnifying-glass')
            ->color('gray')
            ->schema([
                Select::make('item')
                    ->label('What to search for')
                    ->options(fn () => WishlistItem::orderBy('priority')->orderBy('name')->pluck('name', 'id'))
                    ->searchable()
                    ->required(),
            ])
            ->modalSubmitActionLabel('Search now')
            ->action(fn (array $data) => self::runFor(WishlistItem::findOrFail($data['item'])));
    }

    /** Row action for a single wishlist item. */
    public static function forRecord(): Action
    {
        return Action::make('searchNow')
            ->label('Search now')
            ->icon('heroicon-m-arrow-path')
            ->action(fn (WishlistItem $record) => self::runFor($record));
    }

    private static function runFor(WishlistItem $item): void
    {
        $run = app(ManualSearch::class)->runOne($item);
        Notification::make()
            ->title("{$item->name}: {$run->new_matches} new matches")
            ->body($run->blocked ? "Craigslist refused the search ({$run->blocked})." : "{$run->searches} searches, {$run->parsed} listings checked.")
            ->{$run->blocked ? 'warning' : 'success'}()
            ->send();
    }
}
