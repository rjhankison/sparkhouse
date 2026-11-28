<?php

namespace App\Filament\Widgets;

use App\Models\MoveTask;
use Filament\Tables\Columns\CheckboxColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class NextTasks extends TableWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Up next';

    public function table(Table $table): Table
    {
        return $table
            ->query(MoveTask::query()->where('done', false)->orderBy('sort'))
            ->paginated(false)
            ->modifyQueryUsing(fn ($query) => $query->limit(6))
            ->columns([
                CheckboxColumn::make('done')->label(''),
                TextColumn::make('title')->label('Task')->wrap()->description(fn (MoveTask $r) => $r->phase),
                TextColumn::make('due_on')->label('Do by')->date('D M j')
                    ->color(fn (MoveTask $r) => $r->due_on?->isPast() ? 'danger' : null),
            ]);
    }
}
