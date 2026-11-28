<?php

namespace App\Filament\Resources\GroceryItems\Tables;

use Filament\Actions\BulkAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\CheckboxColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class GroceryItemsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->paginated(false)
            ->defaultGroup('section')
            ->columns([
                CheckboxColumn::make('got')->label(''),
                TextColumn::make('name')->searchable(),
            ])
            ->filters([TernaryFilter::make('got')->label('Got it')->default(false)])
            ->recordActions([EditAction::make()->iconButton(), DeleteAction::make()->iconButton()])
            ->toolbarActions([
                BulkAction::make('reset')->label('Start a new list (uncheck all)')
                    ->action(fn (Collection $records) => $records->each->update(['got' => false])),
            ]);
    }
}
