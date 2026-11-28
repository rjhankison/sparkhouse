<?php

namespace App\Filament\Resources\WishlistItems\Pages;

use App\Filament\Resources\WishlistItems\WishlistItemResource;
use App\Services\Examples;
use App\Services\Rescorer;
use Filament\Actions\DeleteAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;

class EditWishlistItem extends EditRecord
{
    protected static string $resource = WishlistItemResource::class;

    public function usePick(string $key): void
    {
        $pick = collect($this->record->picks())->firstWhere('key', $key);
        if (! $pick) {
            return;
        }
        app(Examples::class)->fromPick($this->record, $pick);
        app(Rescorer::class)->run();
        $this->dispatch('examples-changed');
        Notification::make()->title('Saved as an example')->body('Matches that look like it now rank higher.')->success()->send();
    }

    public function dropPick(string $key): void
    {
        $pick = collect($this->record->picks())->firstWhere('key', $key);
        if ($pick) {
            $this->record->examples()->where('image_url', $pick['image_url'])->delete();
            app(Rescorer::class)->run();
            $this->dispatch('examples-changed');
        }
    }

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
