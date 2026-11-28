<?php

namespace App\Filament\Resources\MoveTasks\Pages;

use App\Filament\Resources\MoveTasks\MoveTaskResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditMoveTask extends EditRecord
{
    protected static string $resource = MoveTaskResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
