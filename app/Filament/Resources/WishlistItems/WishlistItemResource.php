<?php

namespace App\Filament\Resources\WishlistItems;

use App\Filament\Resources\WishlistItems\Pages\CreateWishlistItem;
use App\Filament\Resources\WishlistItems\Pages\EditWishlistItem;
use App\Filament\Resources\WishlistItems\Pages\ListWishlistItems;
use App\Filament\Resources\WishlistItems\Schemas\WishlistItemForm;
use App\Filament\Resources\WishlistItems\Tables\WishlistItemsTable;
use App\Models\WishlistItem;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

class WishlistItemResource extends Resource
{
    protected static ?string $model = WishlistItem::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClipboardDocumentList;

    protected static ?string $navigationLabel = 'Wishlist';

    protected static ?int $navigationSort = 2;

    protected static ?string $recordTitleAttribute = 'name';

    public static function form(Schema $schema): Schema
    {
        return WishlistItemForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return WishlistItemsTable::configure($table);
    }

    public static function getRelations(): array
    {
        return \App\Models\User::viewerIsOwner() ? [RelationManagers\ExamplesRelationManager::class] : [];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWishlistItems::route('/'),
            'create' => CreateWishlistItem::route('/create'),
            'edit' => EditWishlistItem::route('/{record}/edit'),
        ];
    }
}
