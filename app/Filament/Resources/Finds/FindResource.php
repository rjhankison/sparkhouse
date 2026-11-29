<?php

namespace App\Filament\Resources\Finds;

use App\Filament\Resources\Finds\Pages\ListFinds;
use App\Models\Find;
use App\Models\Piece;
use App\Services\FindReview;
use App\Services\Rescorer;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ViewColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;

/** Finds sent by friends and family through a share link, waiting for Rich's review. */
class FindResource extends Resource
{
    use \App\Filament\Concerns\OwnerOnly;

    protected static ?string $model = Find::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedGift;

    protected static ?string $navigationLabel = 'Finds from family';

    protected static ?int $navigationSort = 2;

    public static function getNavigationBadge(): ?string
    {
        $n = Find::where('status', 'pending')->count();

        return $n ? (string) $n : null;
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with(['piece.wishlistItems', 'room', 'shareLink', 'listing']))
            ->columns([
                ViewColumn::make('photos')->label('')->view('filament.finds.photos'),
                TextColumn::make('code')->label('For')->weight('bold')->default('Fun find')
                    ->description(fn (Find $r) => Str::limit($r->piece ? $r->piece->name.($r->room ? ' · '.$r->room->name : '') : ($r->room ? 'maybe the '.$r->room->name : 'not sure where it goes'), 60)),
                TextColumn::make('note')->label('Their note')->wrap()->limit(160)->placeholder('—')
                    ->description(fn (Find $r) => collect([$r->price !== null ? '$'.$r->price : null, 'from '.$r->fromLabel(), $r->created_at?->diffForHumans()])->filter()->implode(' · ')),
                TextColumn::make('url')->label('Link')->formatStateUsing(fn ($state) => $state ? Str::limit(parse_url($state, PHP_URL_HOST) ?: $state, 30) : null)
                    ->url(fn (Find $r) => $r->url, shouldOpenInNewTab: true)->color('primary')->placeholder('—'),
                TextColumn::make('status')->badge()->formatStateUsing(fn ($state) => Find::STATUSES[$state] ?? $state)
                    ->color(fn ($state) => match ($state) {
                        'pending' => 'warning', 'approved' => 'success', default => 'gray'
                    }),
            ])
            ->filters([
                SelectFilter::make('status')->options(Find::STATUSES)->default('pending'),
            ])
            ->recordActions([
                Action::make('assign')->label(fn (Find $r) => $r->piece ? 'Change code' : 'Assign a code')->icon('heroicon-m-tag')
                    ->color(fn (Find $r) => $r->piece ? 'gray' : 'primary')
                    ->visible(fn (Find $r) => $r->status !== 'approved' || ! $r->piece)
                    ->modalHeading('Which piece is it for?')->modalSubmitActionLabel('Assign')
                    ->fillForm(fn (Find $r) => ['piece_id' => $r->piece_id])
                    ->schema(fn (Find $r) => [Select::make('piece_id')->label('Code on the plan')->required()->searchable()
                        ->options(fn () => Piece::with('room')->inPlanOrder()->get()
                            ->sortBy(fn (Piece $p) => $r->room_id && $p->room_id === $r->room_id ? 0 : 1, SORT_REGULAR)
                            ->groupBy(fn (Piece $p) => $p->room?->name ?? 'Other')
                            ->map(fn ($g) => $g->mapWithKeys(fn (Piece $p) => [$p->id => $p->label()])->all())->all())])
                    ->action(function (Find $r, array $data) {
                        $p = Piece::findOrFail($data['piece_id']);
                        $r->update(['piece_id' => $p->id, 'code' => $p->code, 'room_id' => $p->room_id]);
                        Notification::make()->title('Now a find for '.$p->label())->success()->send();
                    }),
                Action::make('swipe')->label('Add to Swipe')->icon('heroicon-m-hand-thumb-up')->color('primary')
                    ->visible(fn (Find $r) => $r->status !== 'approved' && app(FindReview::class)->item($r))
                    ->action(function (Find $r) {
                        app(FindReview::class)->toSwipe($r);
                        Notification::make()->title('Added to Swipe')->body('It\'s at the front of your queue.')->success()->send();
                    }),
                Action::make('example')->label('Keep as example')->icon('heroicon-m-bookmark')->color('gray')
                    ->visible(fn (Find $r) => $r->status !== 'approved' && $r->piece)
                    ->action(function (Find $r) {
                        app(FindReview::class)->asExample($r);
                        app(Rescorer::class)->run();
                        Notification::make()->title('Kept as an example for '.$r->code)->success()->send();
                    }),
                Action::make('pick')->label(fn (Find $r) => 'Select for '.$r->code)->icon('heroicon-m-check-badge')->color('success')
                    ->visible(fn (Find $r) => $r->piece && $r->piece->selected_find_id !== $r->id)
                    ->requiresConfirmation()->modalDescription('Marks the code as selected with this find, so it shows under Furniture selected in the room.')
                    ->action(function (Find $r) {
                        $r->piece->select(['find_id' => $r->id]);
                        $r->update(['status' => 'approved']);
                        Notification::make()->title($r->code.' marked selected')->success()->send();
                    }),
                Action::make('dismiss')->label('Dismiss')->icon('heroicon-m-x-mark')->color('gray')
                    ->visible(fn (Find $r) => $r->status === 'pending')
                    ->action(fn (Find $r) => $r->update(['status' => 'dismissed'])),
            ])
            ->emptyStateHeading('No finds to review')
            ->emptyStateDescription('When someone sends a find through a share link, it shows up here and your phone gets a notification.');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ListFinds::route('/')];
    }
}
