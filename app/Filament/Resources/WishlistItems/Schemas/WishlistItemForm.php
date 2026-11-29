<?php

namespace App\Filament\Resources\WishlistItems\Schemas;

use App\Filament\Resources\Rooms\RoomResource;
use App\Models\Piece;
use App\Models\WishlistItem;
use App\Support\PlanRooms;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Text;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class WishlistItemForm
{
    private static function links(array $links): HtmlString
    {
        return new HtmlString(collect($links)
            ->map(fn ($url, $label) => '<a class="text-primary-600 underline" target="_blank" rel="noopener" href="'.e($url).'">'.e($label).'</a>')
            ->implode(' · '));
    }

    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(2)
            ->components([
                Section::make('What and where')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')->required()->live(onBlur: true)
                            ->afterStateUpdated(fn ($state, $set, $get) => $get('slug') ? null : $set('slug', Str::slug($state))),
                        TextInput::make('slug')->required()->unique(ignoreRecord: true)->visible(fn () => \App\Models\User::viewerIsOwner()),
                        Select::make('room_id')->relationship('room', 'name')->preload()->visible(fn () => \App\Models\User::viewerIsOwner()),
                        Select::make('pieces')->visible(fn () => \App\Models\User::viewerIsOwner())->label('Codes on the plan')
                            ->relationship('pieces', 'code', fn ($query) => $query->with('room')->orderBy('sort'))
                            ->getOptionLabelFromRecordUsing(fn (Piece $p) => $p->label().($p->room ? ' ('.$p->room->name.')' : ''))
                            ->pivotData(['from_design' => false])
                            ->multiple()->preload()
                            ->helperText(fn (?WishlistItem $record) => $record && $record->pieces->isNotEmpty() ? new HtmlString('See it on the plan: '.$record->pieces->loadMissing('room')
                                ->map(fn (Piece $p) => $p->room ? '<a class="text-primary-600 underline" href="'.e(RoomResource::getUrl('view', ['record' => $p->room]).'#'.Piece::anchor($p->code)).'">'.e($p->code.' in '.PlanRooms::the($p->room->name)).'</a>' : e($p->code))
                                ->implode(' · ')) : 'Which numbered spots in the design book this shops for.'),
                        TextInput::make('area')->label('Spot in the room')->visible(fn () => \App\Models\User::viewerIsOwner()),
                        Select::make('priority')->options([1 => '1 - must have', 2 => '2 - want', 3 => '3 - nice to have', 4 => '4 - someday'])->default(2)->required(),
                        TextInput::make('max_price')->label('Budget')->prefix('$')->numeric(),
                        Toggle::make('active')->label('Still searching')->default(true),
                        Toggle::make('is_guess')->label("Claude's guess")->visible(fn () => \App\Models\User::viewerIsOwner())->helperText('Not something you asked for directly.'),
                        Textarea::make('notes')->rows(3)->columnSpanFull(),
                    ]),
                Section::make('How to search')
                    ->columns(2)
                    ->schema([
                        TagsInput::make('queries')->label('Search terms')->required()->columnSpanFull(),
                        TagsInput::make('must_any')->label('Must mention one of'),
                        TagsInput::make('exclude')->label('Rule out if it mentions'),
                        TagsInput::make('boost')->label('Better if it mentions'),
                        TagsInput::make('avoid')->label('Rather not (scores lower)')
                            ->helperText('Still shown, but ranked lower, and these never earn a style or quality bonus. For example leather on the sectional.'),
                        TagsInput::make('craigslist_categories')->label('Craigslist sections')
                            ->helperText('fua furniture, sga sporting goods, ela electronics, sss everything. Blank means furniture.'),
                    ]),
                Section::make('Fit and quality')
                    ->columns(3)
                    ->schema([
                        TextInput::make('max_length_in')->label('Max width (longest side)')->suffix('in')->numeric()->minValue(1),
                        TextInput::make('max_width_in')->label('Max depth')->suffix('in')->numeric()->minValue(1),
                        TextInput::make('max_height_in')->label('Max height')->suffix('in')->numeric()->minValue(1),
                        TextInput::make('min_weight_lbs')->label('Must hold at least')->suffix('lb')->numeric(),
                        Toggle::make('quality_matters')->label('Prefer quality, long-lasting pieces')->default(true)->columnSpanFull()
                            ->helperText('Boosts solid wood, good brands and materials; marks down particle board, stains and damage.'),
                    ]),
                Section::make('Search by hand')
                    ->description('Facebook Marketplace and OfferUp block automated searches. Open these and save the search with notifications on.')
                    ->visible(fn (?WishlistItem $record) => $record !== null)
                    ->schema([
                        Text::make(fn (?WishlistItem $record) => self::links($record?->handSearchLinks() ?? [])),
                    ]),
                Section::make('Shop for ideas')
                    ->description('New pieces at stores, to find the look you want. Paste a link you like under Examples below, and used pieces like it rank higher.')
                    ->visible(fn (?WishlistItem $record) => $record !== null)
                    ->schema([
                        Text::make(fn (?WishlistItem $record) => self::links($record?->retailLinks() ?? [])),
                    ]),
            ]);
    }
}
