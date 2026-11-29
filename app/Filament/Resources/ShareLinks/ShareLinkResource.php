<?php

namespace App\Filament\Resources\ShareLinks;

use App\Filament\Resources\ShareLinks\Pages\ListShareLinks;
use App\Models\ShareLink;
use Filament\Actions\CreateAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

/** Private links to the house or one room for friends and family. Turn one off and it stops working. */
class ShareLinkResource extends Resource
{
    use \App\Filament\Concerns\OwnerOnly;

    protected static ?string $model = ShareLink::class;

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $modelLabel = 'share link';

    public static function form(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('room_id')->label('What it opens')->relationship('room', 'name')->placeholder('The whole house (every room)'),
            TextInput::make('label')->label('Who it\'s for')->placeholder('Sister')->maxLength(80),
            Toggle::make('show_budget')->label('Show budgets')->helperText('Off: people see sizes and the look, not what you plan to spend.'),
            Toggle::make('active')->label('Link works')->default(true),
        ])->columns(1);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('label')->label('For')->placeholder('—')->weight('bold'),
                TextColumn::make('room.name')->label('Opens')->placeholder('The whole house'),
                TextColumn::make('link')->label('Link')->state(fn (ShareLink $r) => $r->url())->copyable()->copyMessage('Link copied')->limit(48),
                ToggleColumn::make('show_budget')->label('Budgets'),
                ToggleColumn::make('active')->label('Works'),
                TextColumn::make('finds_count')->counts('finds')->label('Finds'),
                TextColumn::make('last_used_at')->label('Last opened')->since()->placeholder('Not yet'),
            ])
            ->headerActions([CreateAction::make()->label('New share link')])
            ->recordActions([EditAction::make()]);
    }

    public static function getPages(): array
    {
        return ['index' => ListShareLinks::route('/')];
    }
}
