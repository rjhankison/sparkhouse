<?php

namespace App\Filament\Resources\WishlistItems\RelationManagers;

use App\Models\WishlistExample;
use App\Services\Examples;
use App\Services\Rescorer;
use Filament\Actions\Action;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

/** Looks Rich likes for this item's code: design-book pins, store links, matches. Thrift matches that look like them rank higher. */
class ExamplesRelationManager extends RelationManager
{
    protected static string $relationship = 'examples';

    protected static ?string $title = 'Examples to look for';

    public function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            TextInput::make('title')->required()->columnSpanFull(),
            TextInput::make('url')->label('Link')->url()->columnSpan(2),
            TextInput::make('store'),
            TextInput::make('image_url')->label('Photo link')->url()->columnSpan(2),
            TextInput::make('price')->prefix('$')->numeric(),
            TextInput::make('width_in')->label('Width')->suffix('in')->numeric(),
            TextInput::make('depth_in')->label('Depth')->suffix('in')->numeric(),
            TextInput::make('height_in')->label('Height')->suffix('in')->numeric(),
            TagsInput::make('words')->label('Look for these words')->helperText('Colors, materials and style. Filled in from the title; edit freely.')->columnSpanFull(),
            Textarea::make('notes')->rows(2)->columnSpanFull(),
        ]);
    }

    public function table(Table $table): Table
    {
        $rescore = fn () => app(Rescorer::class)->run();

        return $table
            ->recordTitleAttribute('title')
            ->columns([
                ImageColumn::make('image_url')->label('')->square()->size(64)
                    ->getStateUsing(fn (WishlistExample $r) => $r->gallery()[0] ?? null),
                TextColumn::make('code')->label('Code')->color('gray')->placeholder('—'),
                TextColumn::make('title')->wrap()->url(fn (WishlistExample $r) => $r->url, shouldOpenInNewTab: true)
                    ->description(fn (WishlistExample $r) => collect([$r->store, $r->price ? '$'.$r->price : null, $r->sizeLabel()])->filter()->implode(' · ')),
                TextColumn::make('words')->label('Look for')->badge(),
            ])
            ->headerActions([
                Action::make('fromLink')
                    ->label('Add from a link')
                    ->icon('heroicon-m-link')
                    ->schema([
                        TextInput::make('url')->label('Product or pin link')->url()->required()
                            ->helperText('Amazon, Home Depot, Wayfair, IKEA, Etsy, Pinterest, any store. Some stores block reading; then add the details yourself.'),
                        Textarea::make('notes')->label('What you like about it')->rows(2),
                    ])
                    ->action(function (array $data) use ($rescore) {
                        $r = app(Examples::class)->read($data['url']);
                        $title = $r['title'] ?? (($r['store'] ?? 'Store').' product');
                        $ex = $this->getOwnerRecord()->examples()->create([
                            'source' => 'link', 'url' => $data['url'], 'store' => $r['store'], 'title' => $title,
                            'image_url' => $r['image_url'] ?? null, 'price' => $r['price'] ?? null,
                            'width_in' => $r['width_in'] ?? null, 'depth_in' => $r['depth_in'] ?? null, 'height_in' => $r['height_in'] ?? null,
                            'words' => Examples::lookWords($title.' '.($r['description'] ?? '').' '.($data['notes'] ?? '')), 'notes' => $data['notes'] ?? null,
                        ]);
                        $rescore();
                        $r['blocked']
                            ? Notification::make()->title(($r['store'] ?? 'That site').' blocked reading the page')->body('Saved the link. Tap Edit to add a title, photo and size.')->warning()->send()
                            : Notification::make()->title('Saved: '.$ex->title)->success()->send();
                    }),
                CreateAction::make()->label('Add by hand')
                    ->mutateDataUsing(fn (array $data) => $data + ['source' => 'link', 'words' => $data['words'] ?: Examples::lookWords($data['title'].' '.($data['notes'] ?? ''))])
                    ->after($rescore),
            ])
            ->recordActions([
                EditAction::make()->after($rescore),
                DeleteAction::make()->after($rescore),
            ])
            ->emptyStateHeading('No examples yet')
            ->emptyStateDescription('Paste a link to something you like, or tap "Use as example" on a match.');
    }
}
