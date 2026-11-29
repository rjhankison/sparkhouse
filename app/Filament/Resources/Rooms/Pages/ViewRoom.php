<?php

namespace App\Filament\Resources\Rooms\Pages;

use App\Filament\Resources\Rooms\RoomResource;
use App\Filament\Resources\ShareLinks\ShareLinkResource;
use App\Models\Listing;
use App\Models\Piece;
use App\Models\ShareLink;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Str;

class ViewRoom extends ViewRecord
{
    protected static string $resource = RoomResource::class;

    public function getTitle(): string
    {
        return $this->record->name;
    }

    public function getSubheading(): ?string
    {
        return $this->record->feel;
    }

    public function setPieceStatus(int $id, string $status): void
    {
        $this->record->pieces()->whereKey($id)->first()?->setStatus($status);
    }

    private function piece(array $arguments): ?Piece
    {
        return $this->record->pieces()->whereKey($arguments['piece'] ?? 0)->first();
    }

    /** "Selected": record which piece Rich chose for the code, so the room shows it. */
    public function selectPieceAction(): Action
    {
        return Action::make('selectPiece')
            ->modalHeading(fn (array $arguments) => 'What did you pick for '.($this->piece($arguments)?->label() ?? 'this code').'?')
            ->modalDescription('Pick one of the matches, or add a photo and note for something you already have. Everything here is optional.')
            ->modalSubmitActionLabel('Mark selected')
            ->fillForm(fn (array $arguments) => ($p = $this->piece($arguments)) ? [
                'listing_id' => $p->selected_listing_id, 'title' => $p->selected_title, 'url' => $p->selected_url,
                'price' => $p->selected_price, 'photos' => $p->selected_photos, 'note' => $p->selected_note,
            ] : [])
            ->schema(fn (array $arguments) => [
                Select::make('listing_id')->label('One of the matches')->searchable()->placeholder('None of them')
                    ->options(fn () => Listing::whereIn('wishlist_item_id', $this->piece($arguments)?->wishlistItems()->pluck('wishlist_items.id') ?? [])
                        ->whereIn('status', ['new', 'interested', 'later', 'bought'])->orderByDesc('score')->limit(50)->get()
                        ->mapWithKeys(fn (Listing $l) => [$l->id => Str::limit($l->title, 60).' · '.$l->priceLabel()])),
                TextInput::make('title')->label('Name')->placeholder('Rust tweed L sectional')->maxLength(250),
                TextInput::make('url')->label('Link')->url()->maxLength(2048),
                TextInput::make('price')->label('Price paid')->prefix('$')->numeric()->minValue(0),
                FileUpload::make('photos')->label('Photos')->image()->multiple()->maxFiles(4)->maxSize(10240)
                    ->disk('public')->directory('selected')->imageResizeTargetWidth(2000)->imageResizeMode('contain'),
                Textarea::make('note')->rows(2),
            ])
            ->action(function (array $data, array $arguments) {
                $this->piece($arguments)?->select($data);
                Notification::make()->title('Marked selected')->success()->send();
            });
    }

    private function roomLink(): ShareLink
    {
        return ShareLink::where('room_id', $this->record->id)->where('active', true)->oldest()->first()
            ?? ShareLink::create(['room_id' => $this->record->id, 'label' => 'Family']);
    }

    /** Stops a share link working right away. Opening Share again makes a fresh one. */
    public function turnOffShare(int $id): void
    {
        ShareLink::whereKey($id)->update(['active' => false]);
        Notification::make()->title('Link turned off')->body('It no longer opens. Tap Share again for a new one.')->success()->send();
    }

    protected function getHeaderActions(): array
    {
        $toReview = $this->record->pieces()->withCount(['examples' => fn ($q) => $q->where('status', 'suggested')])->get()->sum('examples_count');

        return [
            Action::make('examples')->label($toReview ? "Review examples ({$toReview})" : 'Examples')->icon('heroicon-m-photo')
                ->color($toReview ? 'primary' : 'gray')
                ->url(fn () => RoomResource::getUrl('examples', ['record' => $this->record])),
            Action::make('share')->label('Share')->icon('heroicon-m-share')->color('gray')
                ->modalHeading('Share '.$this->record->name)
                ->modalDescription('No login needed. People see what each room needs, sizes and the looks you kept, and can send you finds. Prices you paid and your notes stay private.')
                ->modalContent(fn () => view('filament.rooms.share-modal', ['links' => [
                    ['title' => 'This room', 'link' => $this->roomLink()],
                    ['title' => 'The whole house (every room)', 'link' => ShareLink::where('room_id', null)->where('active', true)->oldest()->first()
                        ?? ShareLink::create(['room_id' => null, 'label' => 'Family'])],
                ]]))
                ->modalSubmitAction(false)->modalCancelActionLabel('Done')
                ->extraModalFooterActions([
                    Action::make('manage')->label('Manage links')->link()->url(ShareLinkResource::getUrl('index')),
                ]),
            EditAction::make(),
        ];
    }
}
