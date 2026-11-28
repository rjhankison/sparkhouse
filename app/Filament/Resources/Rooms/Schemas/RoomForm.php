<?php

namespace App\Filament\Resources\Rooms\Schemas;

use Filament\Forms\Components\ColorPicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\MarkdownEditor;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RoomForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('Room')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')->required(),
                        TextInput::make('feel')->label('How it should feel'),
                        TextInput::make('width_in')->label('Width')->suffix('in')->numeric(),
                        TextInput::make('length_in')->label('Length')->suffix('in')->numeric(),
                        TextInput::make('size')->label('Size notes')->columnSpanFull(),
                        Toggle::make('is_guess')->label("Claude's guess"),
                        TextInput::make('sort')->numeric()->default(0),
                    ]),
                Section::make('Ideas')
                    ->schema([
                        Repeater::make('ideas')->hiddenLabel()->simple(TextInput::make('idea')->required())->reorderable()->addActionLabel('Add idea'),
                    ]),
                Section::make('Style guide')
                    ->description('The look for this room: the layout and design mockups land here.')
                    ->columnSpanFull()
                    ->columns(2)
                    ->schema([
                        MarkdownEditor::make('style_guide')->columnSpanFull(),
                        Repeater::make('palette')->simple(ColorPicker::make('color')->required())->grid(4)->addActionLabel('Add colour'),
                        TagsInput::make('materials')->placeholder('walnut, linen, brass…'),
                        FileUpload::make('style_images')->label('Mockups and inspiration')->image()->multiple()->reorderable()
                            ->disk('public')->directory('style')->columnSpanFull(),
                    ]),
            ]);
    }
}
