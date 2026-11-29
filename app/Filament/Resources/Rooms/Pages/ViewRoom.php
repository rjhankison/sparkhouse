<?php

namespace App\Filament\Resources\Rooms\Pages;

use App\Filament\Resources\Rooms\RoomResource;
use App\Filament\Resources\ShareLinks\ShareLinkResource;
use App\Models\ShareLink;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Pages\ViewRecord;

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
