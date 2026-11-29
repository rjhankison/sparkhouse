<?php

namespace App\Filament\Resources\MoveTasks;

use App\Filament\Resources\MoveTasks\Pages\CreateMoveTask;
use App\Filament\Resources\MoveTasks\Pages\EditMoveTask;
use App\Filament\Resources\MoveTasks\Pages\ListMoveTasks;
use App\Filament\Resources\MoveTasks\Schemas\MoveTaskForm;
use App\Filament\Resources\MoveTasks\Tables\MoveTasksTable;
use App\Models\MoveTask;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class MoveTaskResource extends Resource
{
    use \App\Filament\Concerns\OwnerOnly;

    protected static ?string $model = MoveTask::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $navigationLabel = 'Move plan';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return MoveTaskForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return MoveTasksTable::configure($table);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListMoveTasks::route('/'),
            'create' => CreateMoveTask::route('/create'),
            'edit' => EditMoveTask::route('/{record}/edit'),
        ];
    }
}
