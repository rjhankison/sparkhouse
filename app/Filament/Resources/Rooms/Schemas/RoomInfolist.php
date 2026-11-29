<?php

namespace App\Filament\Resources\Rooms\Schemas;

use App\Filament\Resources\WishlistItems\WishlistItemResource;
use App\Models\Room;
use Filament\Infolists\Components\ColorEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Infolists\Components\ViewEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;

class RoomInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(1)
            ->components([
                Section::make('What this room needs')
                    ->description('Photos of the room, then by code on the plan: the piece, examples of the look, and what you can buy. Tap any photo for the gallery.')
                    ->collapsible()
                    ->schema([
                        ViewEntry::make('pieces')->hiddenLabel()->view('filament.rooms.pieces'),
                    ]),
                Section::make('Photos')
                    ->description('From the rental listing.')
                    ->collapsible()->collapsed()
                    ->schema([
                        ViewEntry::make('photos')->hiddenLabel()->view('filament.rooms.photos'),
                    ])
                    ->visible(fn (Room $record) => filled($record->photos)),
                Section::make('Design')
                    ->collapsible()->collapsed()
                    ->schema([
                        ViewEntry::make('style_images')
                            ->hiddenLabel()
                            ->view('filament.rooms.gallery'),
                    ])
                    ->visible(fn (Room $record) => filled($record->style_images)),
                Grid::make(['default' => 1, 'lg' => 3])->schema([
                    Section::make('The look')
                        ->columnSpan(['lg' => 2])
                        ->schema([
                            TextEntry::make('style_guide')
                                ->hiddenLabel()
                                ->markdown()
                                ->placeholder('No style guide yet.'),
                        ]),
                    Section::make('At a glance')
                        ->columnSpan(1)
                        ->schema([
                            TextEntry::make('feel')->label('How it should feel'),
                            TextEntry::make('size_label')->label('Size')
                                ->getStateUsing(fn (Room $r) => $r->sizeLabel() ?? $r->size),
                            ColorEntry::make('palette')->label('Palette'),
                            TextEntry::make('materials')->badge()->color('gray'),
                            TextEntry::make('shopping')
                                ->label('Shopping for this room')
                                ->getStateUsing(fn (Room $r) => new HtmlString($r->wishlistItems()->orderBy('priority')->get()
                                    ->map(fn ($i) => '<a class="underline" href="'.e(WishlistItemResource::getUrl('edit', ['record' => $i])).'">'.e($i->label()).'</a>'
                                        .($i->bought_at ? ' ✓' : ''))
                                    ->implode('<br>') ?: '—')),
                            TextEntry::make('ideas')->listWithLineBreaks()->bulleted(),
                        ]),
                ]),
            ]);
    }
}
