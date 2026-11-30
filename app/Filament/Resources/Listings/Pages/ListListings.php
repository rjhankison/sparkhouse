<?php

namespace App\Filament\Resources\Listings\Pages;

use App\Filament\Actions\AddByLinkAction;
use App\Filament\Actions\SearchActions;
use App\Filament\Resources\Listings\ListingResource;
use App\Models\Listing;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Database\Eloquent\Builder;

class ListListings extends ListRecords
{
    protected static string $resource = ListingResource::class;

    protected ?string $subheading = 'Craigslist finds scored for your wishlist, room sizes and quality. Facebook and OfferUp links are on each wishlist item.';

    /** "Contacted": every listing you've messaged, whatever its status, newest first, to keep up with sellers. */
    public function getTabs(): array
    {
        return [
            'matches' => Tab::make('Matches'),
            'contacted' => Tab::make('Contacted')
                ->icon('heroicon-m-chat-bubble-left-right')
                ->badge(fn () => Listing::whereNotNull('contacted_at')->whereNotIn('status', ['sold', 'dismissed', 'bought'])->count() ?: null)
                ->modifyQueryUsing(fn (Builder $query) => $query->whereNotNull('contacted_at')),
        ];
    }

    protected function getHeaderActions(): array
    {
        return [AddByLinkAction::make(), SearchActions::one(), SearchActions::all()];
    }
}
