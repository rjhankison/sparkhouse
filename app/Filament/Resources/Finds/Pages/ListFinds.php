<?php

namespace App\Filament\Resources\Finds\Pages;

use App\Filament\Resources\Finds\FindResource;
use App\Filament\Resources\ShareLinks\ShareLinkResource;
use Filament\Actions\Action;
use Filament\Resources\Pages\ListRecords;

class ListFinds extends ListRecords
{
    protected static string $resource = FindResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Action::make('links')->label('Share links')->icon('heroicon-m-link')->color('gray')->url(ShareLinkResource::getUrl('index')),
        ];
    }
}
