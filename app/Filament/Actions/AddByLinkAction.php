<?php

namespace App\Filament\Actions;

use App\Models\WishlistItem;
use App\Services\LinkedListing;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;

/** "Add a listing by link": anything Rich finds himself gets scored and fit-checked like a Craigslist match. */
class AddByLinkAction
{
    public static function make(): Action
    {
        return Action::make('addByLink')
            ->label('Add by link')
            ->icon('heroicon-m-link')
            ->modalHeading('Add a listing you found')
            ->modalDescription('Paste a link from Facebook Marketplace, OfferUp, an estate sale or any site. Facebook and OfferUp pages can\'t be read automatically, so copy the title, price and size from the post.')
            ->modalSubmitActionLabel('Check it')
            ->schema([
                TextInput::make('url')->label('Link')->url()->required(),
                Select::make('wishlist_item_id')->label('For')
                    ->options(fn () => WishlistItem::where('active', true)->orderBy('priority')->pluck('name', 'id'))
                    ->placeholder('Let Sparkhouse pick')->searchable(),
                TextInput::make('title')->helperText('Leave blank to read it from the page, where the site allows.'),
                Grid::make(2)->schema([
                    TextInput::make('price')->prefix('$')->numeric(),
                    TextInput::make('location')->placeholder('Verona'),
                ]),
                Textarea::make('details')->label('Size, condition, anything from the post')->rows(3)
                    ->placeholder('Solid oak, 80" x 42" x 65" tall, holds 250 lb per bunk'),
                TextInput::make('image_url')->label('Photo link')->url()->helperText('Optional. Long-press the photo in the post and copy its address.'),
            ])
            ->action(function (array $data, Action $action) {
                $r = app(LinkedListing::class)->add($data);
                if (! $r['listing']) {
                    Notification::make()->title($r['error'])->warning()->send();
                    $action->halt();
                }
                $l = $r['listing'];
                Notification::make()
                    ->title('Added: score '.$l->score.($l->fit['label'] ?? null ? ' · '.$l->fit['label'] : ''))
                    ->body(collect([$l->suggested_room ? 'For '.\App\Support\PlanRooms::the($l->suggested_room) : $l->wishlistItem->name, $l->fit['notes'][0] ?? null])->filter()->implode('. '))
                    ->success()->send();
            });
    }
}
