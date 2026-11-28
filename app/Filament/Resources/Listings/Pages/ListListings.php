<?php

namespace App\Filament\Resources\Listings\Pages;

use App\Filament\Resources\Listings\ListingResource;
use App\Services\ListingPoller;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;

class ListListings extends ListRecords
{
    protected static string $resource = ListingResource::class;

    protected ?string $subheading = 'Craigslist finds scored for your wishlist, room sizes and quality. Facebook and OfferUp links are on each wishlist item.';

    protected function getHeaderActions(): array
    {
        return [
            Action::make('poll')
                ->label('Search now')
                ->icon('heroicon-m-arrow-path')
                ->requiresConfirmation()
                ->modalDescription('Runs a full Craigslist search now. It takes a few minutes and sends phone alerts for new matches.')
                ->action(function () {
                    set_time_limit(900);
                    $run = app(ListingPoller::class)->run();
                    Notification::make()
                        ->title("{$run->searches} searches, {$run->new_matches} new matches")
                        ->body($run->blocked ? "Craigslist refused part of the run: {$run->blocked}" : null)
                        ->{$run->blocked ? 'warning' : 'success'}()
                        ->send();
                }),
        ];
    }
}
