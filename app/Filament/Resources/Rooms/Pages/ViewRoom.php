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
        return ShareLink::firstOrCreate(['room_id' => $this->record->id, 'active' => true], ['label' => 'Family']);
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
                ->modalDescription('Anyone with the link can see what this room needs and the looks you kept, and send you finds. No login; your address and notes stay private.')
                ->schema(fn () => [
                    TextInput::make('url')->label('Link to this room')->readOnly()->copyable()
                        ->default(fn () => $this->roomLink()->url()),
                    TextInput::make('house')->label('Or the whole house (every room)')->readOnly()->copyable()
                        ->default(fn () => ShareLink::firstOrCreate(['room_id' => null, 'active' => true], ['label' => 'Family'])->url()),
                ])
                ->modalSubmitAction(false)->modalCancelActionLabel('Done')
                ->extraModalFooterActions([
                    Action::make('manage')->label('Manage links')->link()->url(ShareLinkResource::getUrl('index')),
                ]),
            EditAction::make(),
        ];
    }
}
