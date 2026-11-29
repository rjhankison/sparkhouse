<?php

namespace App\Filament\Resources\Rooms\Pages;

use App\Filament\Resources\Rooms\RoomResource;
use Filament\Actions\Action;
use Filament\Actions\EditAction;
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

    protected function getHeaderActions(): array
    {
        $toReview = $this->record->pieces()->withCount(['examples' => fn ($q) => $q->where('status', 'suggested')])->get()->sum('examples_count');

        return [
            Action::make('examples')->label($toReview ? "Review examples ({$toReview})" : 'Examples')->icon('heroicon-m-photo')
                ->color($toReview ? 'primary' : 'gray')
                ->url(fn () => RoomResource::getUrl('examples', ['record' => $this->record])),
            EditAction::make(),
        ];
    }
}
