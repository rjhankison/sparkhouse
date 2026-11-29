<?php

namespace App\Filament\Resources\ShareLinks\Pages;

use App\Filament\Resources\ShareLinks\ShareLinkResource;
use Filament\Resources\Pages\ListRecords;

class ListShareLinks extends ListRecords
{
    protected static string $resource = ShareLinkResource::class;

    public function getSubheading(): ?string
    {
        return 'Private links for friends and family. No login; turn one off and it stops working. People see what each room needs and the looks you kept, never your address, notes or matches.';
    }
}
