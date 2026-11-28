<?php

namespace App\Filament\Resources\Listings\Pages;

use App\Filament\Actions\AddByLinkAction;
use App\Filament\Actions\SearchActions;
use App\Filament\Resources\Listings\ListingResource;
use Filament\Resources\Pages\ListRecords;

class ListListings extends ListRecords
{
    protected static string $resource = ListingResource::class;

    protected ?string $subheading = 'Craigslist finds scored for your wishlist, room sizes and quality. Facebook and OfferUp links are on each wishlist item.';

    protected function getHeaderActions(): array
    {
        return [AddByLinkAction::make(), SearchActions::one(), SearchActions::all()];
    }
}
