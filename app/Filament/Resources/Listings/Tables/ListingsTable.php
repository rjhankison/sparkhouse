<?php

namespace App\Filament\Resources\Listings\Tables;

use App\Models\Listing;
use App\Models\ListingFeedback;
use App\Models\WishlistItem;
use App\Services\Examples;
use App\Services\PreferenceLearner;
use App\Services\Rescorer;
use App\Support\PlanRooms;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\BulkAction;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\RecordActionsPosition;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class ListingsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('score', 'desc')
            ->modifyQueryUsing(fn (Builder $query, $livewire) => $query->with('wishlistItem')
                // Contacted tab: open conversations first, newest message first; sold and passed ones last.
                ->when(($livewire->activeTab ?? null) === 'contacted', fn (Builder $q) => $q->orderByRaw("status in ('sold', 'dismissed', 'bought')")->orderByDesc('contacted_at')))
            ->columns([
                ImageColumn::make('image_url')
                    ->label('')
                    ->imageWidth(96)
                    ->imageHeight(72)
                    ->extraImgAttributes(['class' => 'rounded-lg object-cover', 'loading' => 'lazy', 'referrerpolicy' => 'no-referrer'])
                    ->defaultImageUrl(asset('icons/no-photo.svg'))
                    ->url(fn (Listing $r) => $r->url, shouldOpenInNewTab: true),
                TextColumn::make('title')
                    ->searchable()
                    ->wrap()
                    ->grow()
                    ->weight('medium')
                    ->url(fn (Listing $r) => $r->url, shouldOpenInNewTab: true)
                    // "Bunk bed · New · Harriet Bee · Even Kids Bunk bed" when Craigslist lists them.
                    ->description(fn (Listing $r) => collect([$r->wishlistItem?->label(), ...array_values($r->detailList())])->filter()->implode(' · ')),
                TextColumn::make('suggested_room')->visible(fn () => \App\Models\User::viewerIsOwner())
                    ->label('Room idea')
                    ->badge()
                    ->url(fn (Listing $r) => $r->suggested_room ? PlanRooms::url($r->suggested_room) : null)
                    ->color('primary')
                    ->description(fn (Listing $r) => $r->suggestion, position: 'below')
                    ->wrap()
                    ->placeholder('—'),
                TextColumn::make('price')
                    ->formatStateUsing(fn ($state, Listing $r) => $r->priceLabel())
                    ->sortable(),
                TextColumn::make('score')
                    ->badge()
                    ->color(fn (int $state) => match (true) {
                        $state >= 9 => 'success',
                        $state >= config('sparkhouse.alert_score') => 'primary',
                        $state >= 0 => 'gray',
                        default => 'danger',
                    })
                    ->sortable(),
                TextColumn::make('reasons')
                    ->label('Why')
                    ->listWithLineBreaks()
                    ->bulleted()
                    ->limitList(4)
                    ->size('sm')
                    ->color('gray'),
                TextColumn::make('style_score')
                    ->label('Style')
                    ->suffix('/10')
                    ->badge()
                    ->color(fn (?int $state) => match (true) {
                        $state === null => 'gray', $state >= 7 => 'success', $state <= 3 => 'danger', default => 'gray'
                    })
                    ->sortable()
                    ->placeholder('—'),
                TextColumn::make('upgrade_score')
                    ->label('Upgradable')
                    ->suffix('/10')
                    ->badge()
                    ->color(fn (?int $state) => match (true) {
                        $state === null => 'gray', $state >= 7 => 'success', $state <= 3 => 'danger', default => 'gray'
                    })
                    ->tooltip(fn (Listing $r) => collect($r->upgrades ?? [])->map(fn ($u) => "{$u['idea']} ({$u['cost']})")->implode("\n") ?: null)
                    ->sortable()
                    ->toggleable()
                    ->placeholder('—'),
                TextColumn::make('fit.label')
                    ->label('Size')
                    ->badge()
                    ->color(fn (Listing $r) => match ($r->fit['status'] ?? null) {
                        'fits' => 'success', 'tight' => 'warning', 'too_big' => 'danger', default => 'gray',
                    })
                    ->tooltip(fn (Listing $r) => implode(' ', $r->fit['notes'] ?? []) ?: null)
                    ->placeholder('—'),
                TextColumn::make('weight_limit_lbs')->label('Holds')->suffix(' lb')->toggleable(),
                TextColumn::make('dimensions')->state(fn (Listing $r) => $r->dimensionsLabel())->toggleable(isToggledHiddenByDefault: true),
                TextColumn::make('location')->toggleable(),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (string $state) => Listing::STATUSES[$state] ?? $state)
                    ->color(fn (string $state) => match ($state) {
                        'interested' => 'warning', 'later' => 'info', 'bought' => 'success', 'dismissed', 'rejected', 'sold' => 'gray', default => 'primary',
                    }),
                TextColumn::make('contacted_at')->label('Messaged')->since()->sortable()
                    ->visible(fn ($livewire) => ($livewire->activeTab ?? null) === 'contacted')
                    ->description(fn (Listing $r) => collect([\App\Services\SellerMessage::prettyPhone($r->seller_phone), $r->seller_email])->filter()->implode(' · ') ?: null),
                TextColumn::make('first_seen_at')->label('Found')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(Listing::STATUSES)
                    ->multiple()
                    ->default(['new', 'interested', 'later'])
                    // The Contacted tab shows every status (sold ones too), so this filter steps aside there.
                    ->query(fn (Builder $query, array $data, $livewire) => (($livewire->activeTab ?? null) === 'contacted' || empty($data['values']))
                        ? $query : $query->whereIn('status', $data['values'])),
                SelectFilter::make('wishlist_item_id')
                    ->label('Looking for')
                    ->options(fn () => WishlistItem::orderBy('priority')->pluck('name', 'id'))
                    ->searchable(),
                TernaryFilter::make('good')
                    ->label('Good matches only')
                    ->default(true)
                    // Not on the Contacted tab: a seller you're talking to shows whatever the score.
                    ->query(fn (Builder $query, array $data, $livewire) => (($livewire->activeTab ?? null) !== 'contacted' && ($data['value'] ?? null))
                        ? $query->where('score', '>=', config('sparkhouse.alert_score') - 2) : $query),
            ])
            ->recordActions([
                Action::make('decline')
                    ->label('Not for me')
                    ->tooltip('Decline this match')
                    ->icon('heroicon-m-x-mark')
                    ->iconButton()
                    ->color('danger')
                    ->visible(fn (Listing $r) => in_array($r->status, ['new', 'interested', 'later'], true))
                    ->modalHeading('Pass on this one?')
                    ->modalDescription('Saying why helps future matches. Both fields are optional.')
                    ->modalSubmitActionLabel('Pass')
                    ->modalWidth('md')
                    ->schema([
                        CheckboxList::make('reasons')->label("What didn't you like?")->options(ListingFeedback::REASONS)->columns(2),
                        Textarea::make('note')->label('Anything else?')->rows(2),
                    ])
                    ->action(function (Listing $r, array $data) {
                        $r->update(['status' => 'dismissed', 'decided_at' => now()]);
                        app(PreferenceLearner::class)->record($r, 'decline', $data['reasons'] ?? [], $data['note'] ?? null);
                        Notification::make()->title('Declined')->body($r->title)->send();
                    }),
                ActionGroup::make([
                    Action::make('example')
                        ->label('Use as example')
                        ->icon('heroicon-m-bookmark')
                        ->action(function (Listing $r) {
                            app(Examples::class)->fromListing($r);
                            app(Rescorer::class)->run();
                            Notification::make()->title('Saved as an example for '.$r->wishlistItem->name)->success()->send();
                        }),
                    Action::make('later')
                        ->label('Later: need info')
                        ->icon('heroicon-m-clock')
                        ->visible(fn (Listing $r) => $r->status !== 'later')
                        ->action(fn (Listing $r) => $r->update(['status' => 'later', 'decided_at' => now()])),
                    Action::make('interested')
                        ->icon('heroicon-m-star')
                        ->action(function (Listing $r) {
                            $r->update(['status' => 'interested', 'decided_at' => now()]);
                            app(PreferenceLearner::class)->record($r, 'keep');
                        }),
                    Action::make('contacted')
                        ->label('I messaged them')
                        ->icon('heroicon-m-chat-bubble-left-right')
                        ->visible(fn (Listing $r) => ! $r->contacted_at && ! in_array($r->status, ['sold', 'bought'], true))
                        ->action(function (Listing $r) {
                            $r->update(['contacted_at' => now()] + (in_array($r->status, ['new', 'rejected'], true) ? ['status' => 'interested', 'decided_at' => now()] : []));
                            Notification::make()->title('Added to Contacted')->success()->send();
                        }),
                    Action::make('sold')
                        ->label('Sold / gone')
                        ->icon('heroicon-m-no-symbol')
                        ->color('gray')
                        ->visible(fn (Listing $r) => ! in_array($r->status, ['sold', 'bought'], true))
                        ->action(function (Listing $r) {
                            $r->update(['status' => 'sold', 'decided_at' => $r->decided_at ?? now()]);
                            Notification::make()->title('Marked sold')->body($r->title)->send();
                        }),
                    Action::make('bought')
                        ->label('Bought it')
                        ->icon('heroicon-m-check-badge')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalDescription('Marks this listing bought and stops searching for this item.')
                        ->action(function (Listing $r) {
                            $r->update(['status' => 'bought']);
                            $r->wishlistItem->markBought();
                            Notification::make()->title("Nice find. Stopped searching for {$r->wishlistItem->name}.")->success()->send();
                        }),
                    Action::make('open')
                        ->label('Open on Craigslist')
                        ->icon('heroicon-m-arrow-top-right-on-square')
                        ->url(fn (Listing $r) => $r->url, shouldOpenInNewTab: true),
                ]),
            ], position: RecordActionsPosition::BeforeColumns)
            ->toolbarActions([
                BulkAction::make('dismiss')
                    ->label('Decline selected')
                    ->icon('heroicon-m-x-mark')
                    ->action(fn (Collection $records) => $records->each->update(['status' => 'dismissed', 'decided_at' => now()])),
            ]);
    }
}
