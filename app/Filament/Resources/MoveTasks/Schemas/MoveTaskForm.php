<?php

namespace App\Filament\Resources\MoveTasks\Schemas;

use App\Models\MoveTask;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class MoveTaskForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            Textarea::make('title')->label('Task')->required()->rows(2)->columnSpanFull(),
            Select::make('phase')->required()
                ->options(fn () => MoveTask::query()->orderBy('sort')->pluck('phase', 'phase')->unique())
                ->createOptionForm([TextInput::make('phase')->required()])
                ->createOptionUsing(fn (array $data) => $data['phase']),
            DatePicker::make('due_on')->label('Do by'),
            Toggle::make('done'),
            Toggle::make('is_guess')->label("Claude's suggestion"),
            TextInput::make('sort')->numeric()->default(fn () => (MoveTask::max('sort') ?? 0) + 1),
        ]);
    }
}
