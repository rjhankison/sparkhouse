<?php

namespace App\Filament\Resources\MoveTasks\Pages;

use App\Filament\Resources\MoveTasks\MoveTaskResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListMoveTasks extends ListRecords
{
    protected static string $resource = MoveTaskResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
