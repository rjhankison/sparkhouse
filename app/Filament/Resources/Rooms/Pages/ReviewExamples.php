<?php

namespace App\Filament\Resources\Rooms\Pages;

use App\Filament\Resources\Rooms\RoomResource;
use App\Models\WishlistExample;
use App\Services\Rescorer;
use Filament\Actions\Action;
use Filament\Resources\Pages\Concerns\InteractsWithRecord;
use Filament\Resources\Pages\Page;
use Livewire\Attributes\Url;

/** Rich goes through a room's design-book examples code by code and keeps the looks he agrees with. */
class ReviewExamples extends Page
{
    use InteractsWithRecord;

    protected static string $resource = RoomResource::class;

    protected string $view = 'filament.rooms.review-examples';

    #[Url]
    public string $show = 'all';

    public function mount(int|string $record): void
    {
        $this->record = $this->resolveRecord($record);
    }

    public function getTitle(): string
    {
        return 'Examples for '.$this->record->name;
    }

    public function getSubheading(): ?string
    {
        return 'Keep the looks you like. Kept examples show on the room and help rank thrift matches; skipped ones are hidden.';
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('room')->label('Back to the room')->color('gray')->icon('heroicon-m-arrow-left')
                ->url(fn () => RoomResource::getUrl('view', ['record' => $this->record])),
        ];
    }

    public function setStatus(int $id, string $status): void
    {
        if (! array_key_exists($status, WishlistExample::STATUSES)) {
            return;
        }
        $ex = WishlistExample::whereKey($id)->whereHas('piece', fn ($q) => $q->where('room_id', $this->record->id))->first();
        if (! $ex) {
            return;
        }
        $ex->update(['status' => $status]);
        if ($ex->wishlist_item_id) {
            app(Rescorer::class)->run();
        }
    }

    protected function getViewData(): array
    {
        $pieces = $this->record->pieces()->with(['examples', 'wishlistItems'])->get();
        $all = $pieces->flatMap->examples;

        return [
            'pieces' => $pieces,
            'counts' => ['all' => $all->count()] + collect(WishlistExample::STATUSES)->map(fn ($l, $k) => $all->where('status', $k)->count())->all(),
        ];
    }
}
