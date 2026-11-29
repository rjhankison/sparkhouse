<?php

namespace App\Filament\Resources\WishlistItems\Tables;

use App\Filament\Actions\SearchActions;
use App\Models\WishlistItem;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class WishlistItemsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('priority')
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['room', 'pieces'])->withCount([
                'listings as good_matches_count' => fn (Builder $l) => $l->where('score', '>=', config('sparkhouse.alert_score'))->whereIn('status', ['new', 'interested']),
            ]))
            ->columns([
                TextColumn::make('code')->label('Code')->visible(fn () => \App\Models\User::viewerIsOwner())->state(fn (WishlistItem $r) => $r->codeLabel())->placeholder('—')->color('gray')->size('sm'),
                TextColumn::make('name')->searchable()->weight('medium')->wrap()
                    ->description(fn (WishlistItem $r) => $r->is_guess ? "Claude's guess" : null),
                TextColumn::make('room.name')->label('Room')->sortable()->visible(fn () => \App\Models\User::viewerIsOwner()),
                TextColumn::make('priority')->badge()->sortable()
                    ->color(fn (int $state) => [1 => 'danger', 2 => 'warning'][$state] ?? 'gray'),
                TextColumn::make('max_price')->label('Budget')->prefix('$')->sortable(),
                TextColumn::make('examples_count')->label('Examples')->visible(fn () => \App\Models\User::viewerIsOwner())->counts('examples')->badge()->color('gray'),
                TextColumn::make('good_matches_count')->label('Matches')->badge()->color('success')->sortable(),
                ToggleColumn::make('active')->label('Searching'),
                IconColumn::make('bought_at')->label('Bought')->boolean()->getStateUsing(fn (WishlistItem $r) => $r->bought_at !== null),
            ])
            ->filters([
                SelectFilter::make('room')->relationship('room', 'name')->visible(fn () => \App\Models\User::viewerIsOwner()),
                TernaryFilter::make('active')->label('Still searching'),
                TernaryFilter::make('is_guess')->label("Claude's guesses")->visible(fn () => \App\Models\User::viewerIsOwner()),
            ])
            ->recordActions([
                ActionGroup::make(collect(['Facebook Marketplace', 'OfferUp', 'Craigslist free'])->map(
                    fn (string $site) => Action::make('search-'.str($site)->slug())
                        ->label($site)
                        ->icon('heroicon-m-magnifying-glass')
                        ->url(fn (WishlistItem $r) => $r->handSearchLinks()[$site], shouldOpenInNewTab: true)
                )->all())->label('Search by hand')->icon('heroicon-m-magnifying-glass')->button()->outlined()->size('sm'),
                ActionGroup::make(collect(['Pinterest', 'Etsy', 'Wayfair', 'IKEA', 'Ashley', 'Amazon', 'Target', 'Home Depot', 'Best Buy'])->map(
                    fn (string $site) => Action::make('shop-'.str($site)->slug())
                        ->label($site)
                        ->icon('heroicon-m-shopping-bag')
                        ->visible(fn (WishlistItem $r) => isset($r->retailLinks()[$site]))
                        ->url(fn (WishlistItem $r) => $r->retailLinks()[$site] ?? null, shouldOpenInNewTab: true)
                )->all())->label('Shop for ideas')->icon('heroicon-m-shopping-bag')->button()->outlined()->size('sm'),
                SearchActions::forRecord()->iconButton()->tooltip('Search Craigslist now'),
                EditAction::make(),
            ]);
    }
}
