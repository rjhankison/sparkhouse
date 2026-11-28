<?php

namespace App\Filament\Widgets;

use App\Filament\Resources\Listings\Tables\ListingsTable;
use App\Models\Listing;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;

class TopMatches extends TableWidget
{
    protected static bool $isLazy = false;

    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    protected static ?string $heading = 'Best new finds';

    public function table(Table $table): Table
    {
        return ListingsTable::configure($table)
            ->query(Listing::query()->where('status', 'new')->where('score', '>=', config('sparkhouse.alert_score')))
            ->filters([])
            ->toolbarActions([])
            ->defaultPaginationPageOption(5);
    }
}
