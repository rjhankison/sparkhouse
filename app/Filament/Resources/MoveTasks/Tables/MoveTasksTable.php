<?php

namespace App\Filament\Resources\MoveTasks\Tables;

use App\Models\MoveTask;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\CheckboxColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;

class MoveTasksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->paginated(false)
            ->defaultGroup(Group::make('phase')->orderQueryUsing(fn ($query) => $query)->collapsible())
            ->columns([
                CheckboxColumn::make('done')->label(''),
                TextColumn::make('title')->label('Task')->wrap()
                    ->description(fn (MoveTask $r) => $r->is_guess ? "Claude's suggestion" : null),
                TextColumn::make('due_on')->label('Do by')->date('D M j')
                    ->color(fn (MoveTask $r) => ! $r->done && $r->due_on?->isPast() ? 'danger' : null),
            ])
            ->filters([
                TernaryFilter::make('done')->default(false)->label('Done'),
            ])
            ->recordActions([EditAction::make()->iconButton(), DeleteAction::make()->iconButton()]);
    }
}
