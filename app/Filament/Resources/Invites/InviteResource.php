<?php

namespace App\Filament\Resources\Invites;

use App\Filament\Concerns\OwnerOnly;
use App\Filament\Resources\Invites\Pages\ListInvites;
use App\Models\Invite;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Invite links for friends who want Sparkhouse to search for them, and who signed up. */
class InviteResource extends Resource
{
    use OwnerOnly;

    protected static ?string $model = Invite::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserPlus;

    protected static ?string $navigationLabel = 'Friends';

    protected static ?string $modelLabel = 'invite';

    protected static ?int $navigationSort = 9;

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->modifyQueryUsing(fn ($query) => $query->with(['user' => fn ($u) => $u->withCount('wishlistItems')]))
            ->columns([
                TextColumn::make('label')->label('For')->placeholder('—')->weight('bold')
                    ->description(fn (Invite $r) => $r->user ? $r->user->name.' · '.$r->user->email : null),
                TextColumn::make('status')->badge()
                    ->state(fn (Invite $r) => match (true) {
                        ! $r->active => 'Turned off',
                        ! $r->user => 'Not used yet',
                        ! $r->user->onboarded_at => 'Signed up, setting up',
                        default => 'Searching',
                    })
                    ->color(fn ($state) => match ($state) {
                        'Searching' => 'success', 'Not used yet' => 'warning', default => 'gray'
                    }),
                TextColumn::make('user.area_label')->label('Area')->placeholder('—'),
                TextColumn::make('user.wishlist_items_count')->label('Items')->placeholder('—'),
                TextColumn::make('user.welcome_sent_at')->label('First email')->since()->placeholder('—'),
                TextColumn::make('created_at')->label('Made')->since(),
            ])
            ->recordActions([
                Action::make('copy')->label('Copy link')->icon('heroicon-m-clipboard')
                    ->visible(fn (Invite $r) => $r->usable())
                    ->modalHeading('Invite link')->modalSubmitAction(false)->modalCancelActionLabel('Done')
                    ->modalContent(fn (Invite $r) => view('filament.invites.link', ['url' => $r->url()])),
                Action::make('off')->label('Turn off')->icon('heroicon-m-no-symbol')->color('gray')
                    ->visible(fn (Invite $r) => $r->active)
                    ->requiresConfirmation()->modalDescription('The link stops working. If they already signed up, they can no longer sign in.')
                    ->action(function (Invite $r) {
                        $r->update(['active' => false]);
                        Notification::make()->title('Invite turned off')->success()->send();
                    }),
            ])
            ->emptyStateHeading('No friends yet')
            ->emptyStateDescription('Make an invite link and text it to a friend. They set up their area, what they want and their style, and get matches by email.');
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getPages(): array
    {
        return ['index' => ListInvites::route('/')];
    }
}
