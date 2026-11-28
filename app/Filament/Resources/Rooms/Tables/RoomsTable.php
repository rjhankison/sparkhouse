<?php

namespace App\Filament\Resources\Rooms\Tables;

use App\Models\Room;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class RoomsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort')
            ->reorderable('sort')
            ->modifyQueryUsing(fn ($query) => $query->withCount([
                'wishlistItems as open_items_count' => fn ($w) => $w->where('active', true),
                'wishlistItems as bought_items_count' => fn ($w) => $w->whereNotNull('bought_at'),
            ]))
            ->columns([
                ImageColumn::make('cover')
                    ->label('')
                    ->disk('public')
                    ->getStateUsing(fn (Room $r) => $r->photos[0]['path'] ?? collect($r->style_images ?? [])->first(fn ($p) => ! str_contains($p, '-plan.')))
                    ->imageHeight(64)
                    ->imageWidth(96)
                    ->extraImgAttributes(['class' => 'rounded-lg object-cover']),
                TextColumn::make('name')->weight('medium')->description(fn (Room $r) => $r->feel),
                TextColumn::make('size_label')->label('Size')->getStateUsing(fn (Room $r) => $r->sizeLabel() ?? $r->size)->wrap(),
                TextColumn::make('open_items_count')->label('Still to find')->badge()->color('warning'),
                TextColumn::make('bought_items_count')->label('Found')->badge()->color('success'),
                IconColumn::make('has_style')->label('Style guide')->boolean()
                    ->getStateUsing(fn (Room $r) => filled($r->style_guide) || filled($r->style_images)),
            ])
            ->recordUrl(fn (Room $r) => \App\Filament\Resources\Rooms\RoomResource::getUrl('view', ['record' => $r]))
            ->recordActions([ViewAction::make(), EditAction::make()]);
    }
}
