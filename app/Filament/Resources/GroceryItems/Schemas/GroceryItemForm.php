<?php

namespace App\Filament\Resources\GroceryItems\Schemas;

use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class GroceryItemForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([
            TextInput::make('name')->required(),
            TextInput::make('section')->required()->datalist(['Pantry', 'Fridge', 'Freezer', 'House']),
            Toggle::make('got')->label('Got it'),
            Toggle::make('is_guess')->label("Claude's suggestion")->default(false),
        ]);
    }
}
