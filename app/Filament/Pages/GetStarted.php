<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Models\WishlistItem;
use App\Services\CraigslistSites;
use App\Services\Rescorer;
use App\Support\Catalog;
use BackedEnum;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Wizard;
use Filament\Schemas\Components\Wizard\Step;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;

/**
 * A friend's setup, and later their recalibration: where to search, what to find (budget and the size
 * that fits), and their style. The first time through, Sparkhouse searches right away and emails
 * their matches about 30 minutes later.
 */
class GetStarted extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedAdjustmentsHorizontal;

    protected static ?string $slug = 'get-started';

    protected static ?string $navigationLabel = 'My setup';

    protected static ?int $navigationSort = 4;

    protected string $view = 'filament.pages.get-started';

    public ?array $data = [];

    public static function canAccess(): bool
    {
        return ! User::viewerIsOwner();
    }

    public function getTitle(): string
    {
        return $this->user()->onboarded_at ? 'Update your search' : 'Let\'s find your furniture';
    }

    public function getSubheading(): ?string
    {
        return $this->user()->onboarded_at
            ? 'Change your area, what you\'re looking for, sizes or style. Matches are re-scored when you save.'
            : 'Four quick steps. Sparkhouse starts searching as soon as you finish and emails your first matches in about 30 minutes.';
    }

    private function user(): User
    {
        return User::viewer();
    }

    public function mount(): void
    {
        $u = $this->user();
        $items = $u->wishlistItems()->whereNotNull('kind')->get()->keyBy('kind');
        $style = $u->style ?? [];
        $this->form->fill([
            'postal' => $u->postal,
            'craigslist_site' => $u->craigslist_site,
            'radius_miles' => $u->radius_miles ?? 25,
            'kinds' => $items->filter(fn ($i) => $i->active)->keys()->all(),
            'other' => $u->wishlistItems()->whereNull('kind')->where('active', true)->pluck('name')->all(),
            'budget' => $style['budget'] ?? 'middle',
            'sizes' => $items->map(fn ($i) => ['w' => $i->max_length_in, 'd' => $i->max_width_in, 'h' => $i->max_height_in])->all(),
            'styles' => $style['styles'] ?? [],
            'likes' => $style['likes'] ?? [],
            'avoid' => $style['avoid'] ?? [],
            'tall' => $u->tall,
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema->statePath('data')->components([
            Wizard::make([
                Step::make('Where')->icon('heroicon-m-map-pin')->description('Where to search')->schema([
                    TextInput::make('postal')->label('Your zip code')->required()->regex('/^\d{5}$/')->inputMode('numeric')->maxLength(5)
                        ->validationMessages(['regex' => 'Five digits, like 53703.']),
                    Select::make('craigslist_site')->label('Nearest Craigslist area')->required()->searchable()
                        ->options(fn () => app(CraigslistSites::class)->options())
                        ->helperText('Type your city or the nearest big one.'),
                    Radio::make('radius_miles')->label('How far will you drive?')->required()->inline()
                        ->options([10 => '10 miles', 25 => '25 miles', 50 => '50 miles', 100 => '100 miles']),
                ]),
                Step::make('What')->icon('heroicon-m-shopping-bag')->description('What you\'re looking for')->schema([
                    CheckboxList::make('kinds')->label('Pick everything you\'re looking for')->columns(2)->bulkToggleable(false)
                        ->options(collect(Catalog::ITEMS)->map(fn ($i) => $i['name'])->all())
                        ->live()
                        ->requiredWithout('other')->validationMessages(['required_without' => 'Pick at least one, or type something below.']),
                    TagsInput::make('other')->label('Anything else?')->placeholder('Type and press Enter, like "piano" or "bunk bed"')->live(),
                    Radio::make('budget')->label('Budget')->required()
                        ->options(['thrifty' => 'Thrifty: the cheaper the better', 'middle' => 'Middle: fair prices for good pieces', 'more' => 'Room to spend on the right piece'])
                        ->helperText('Sets a starting budget for each piece. You can change any of them on your Wishlist.'),
                ]),
                Step::make('Sizes')->icon('heroicon-m-arrows-pointing-out')->description('What fits (optional)')->schema([
                    Section::make()->description('The largest size that fits your space, in inches. Leave blank if it doesn\'t matter. Pieces that are too big score lower.')
                        ->schema(collect(Catalog::ITEMS)->map(fn ($i, $kind) => Grid::make(3)
                            ->visible(fn (Get $get) => in_array($kind, $get('kinds') ?? [], true))
                            ->schema([
                                TextInput::make("sizes.{$kind}.w")->label($i['name'].': width')->numeric()->minValue(6)->maxValue(400)->suffix('in'),
                                TextInput::make("sizes.{$kind}.d")->label('Depth')->numeric()->minValue(6)->maxValue(400)->suffix('in'),
                                TextInput::make("sizes.{$kind}.h")->label('Height')->numeric()->minValue(6)->maxValue(200)->suffix('in'),
                            ]))->values()->all()),
                ]),
                Step::make('Style')->icon('heroicon-m-swatch')->description('What you like')->schema([
                    CheckboxList::make('styles')->label('Which looks do you love? Pick up to 3.')->required()->columns(1)
                        ->allowHtml()->rules(['array', 'max:3'])->validationMessages(['max' => 'Pick up to 3.'])
                        ->options(collect(Catalog::STYLES)->map(fn ($s) => self::styleLabel($s))->all()),
                    TagsInput::make('likes')->label('Colors or materials you love (optional)')->placeholder('like walnut, velvet, black metal'),
                    TagsInput::make('avoid')->label('Never show me (optional)')->placeholder('like glass tops, white, leather'),
                    Toggle::make('tall')->label('I\'m tall: prefer deep seats, long sofas and roomy chairs'),
                ]),
            ])->submitAction(new HtmlString('<button type="submit" class="fi-btn fi-color fi-color-primary fi-bg-color-600 fi-text-color-0 hover:fi-bg-color-500 fi-btn-size-md relative grid-flow-col items-center justify-center gap-1.5 rounded-lg px-3 py-2 text-sm font-semibold shadow-sm outline-none transition duration-75 bg-primary-600 text-white hover:bg-primary-500" wire:loading.attr="disabled">'
                .($this->user()->onboarded_at ? 'Save and re-score' : 'Start searching').'</button>'))
                ->persistStepInQueryString(),
        ]);
    }

    /** "Mid-century modern" with its colors and a one-line description. */
    public static function styleLabel(array $s): string
    {
        $dots = collect($s['colors'])->map(fn ($c) => '<span style="display:inline-block;width:14px;height:14px;border-radius:999px;background:'.e($c).';border:1px solid rgb(0 0 0 / .15);margin-right:2px;vertical-align:-2px"></span>')->implode('');

        return '<span style="display:inline-flex;flex-direction:column;gap:2px"><strong>'.e($s['label']).'</strong><span>'.$dots
            .' <span style="color:rgb(120 113 108);font-size:.85em">'.e($s['blurb']).'</span></span></span>';
    }

    public function submit(): void
    {
        $data = $this->form->getState();
        $u = $this->user();
        $first = $u->onboarded_at === null;
        $sites = app(CraigslistSites::class)->options();

        $u->forceFill([
            'postal' => $data['postal'],
            'craigslist_site' => $data['craigslist_site'],
            'area_label' => isset($sites[$data['craigslist_site']]) ? ucfirst($sites[$data['craigslist_site']]) : parse_url($data['craigslist_site'], PHP_URL_HOST),
            'radius_miles' => (int) $data['radius_miles'],
            'tall' => (bool) ($data['tall'] ?? false),
            'style' => Catalog::styleWords($data['styles'] ?? [], $data['likes'] ?? [], $data['avoid'] ?? []) + ['budget' => $data['budget']],
        ]);
        if ($first) {
            $u->forceFill(['onboarded_at' => now(), 'welcome_due_at' => now()->addMinutes(30), 'first_search_at' => null]);
        }
        $u->save();

        $this->saveItems($u, $data);

        if ($first) {
            Notification::make()->title('You\'re all set!')
                ->body('Sparkhouse is searching now. Watch your email in about 30 minutes for your first matches, or check Swipe sooner.')
                ->success()->persistent()->send();
            $this->redirect(MyStyle::getUrl());

            return;
        }
        app(Rescorer::class)->run();
        Notification::make()->title('Saved')->body('Your matches were re-scored. New items are searched in the next run, within 2 hours.')->success()->send();
        $this->redirect(MyStyle::getUrl());
    }

    /** One wishlist item per kind picked (and per "anything else"), with budget and size; unpicked ones stop searching. */
    private function saveItems(User $u, array $data): void
    {
        $scale = Catalog::BUDGETS[$data['budget']] ?? 1.0;
        $kinds = $data['kinds'] ?? [];
        foreach (Catalog::ITEMS as $kind => $t) {
            $item = $u->wishlistItems()->where('kind', $kind)->first();
            $size = $data['sizes'][$kind] ?? [];
            $dims = ['max_length_in' => self::inches($size['w'] ?? null), 'max_width_in' => self::inches($size['d'] ?? null), 'max_height_in' => self::inches($size['h'] ?? null)];
            if (! in_array($kind, $kinds, true)) {
                $item?->update(['active' => false]);

                continue;
            }
            if ($item) {
                $item->update(['active' => true, 'max_price' => $item->max_price ?? (int) (round($t['budget'] * $scale / 10) * 10)] + $dims);

                continue;
            }
            $u->wishlistItems()->create([
                'kind' => $kind, 'name' => $t['name'], 'priority' => 2, 'is_guess' => false, 'active' => true,
                'max_price' => (int) (round($t['budget'] * $scale / 10) * 10),
                'queries' => $t['queries'], 'must_any' => $t['must_any'], 'exclude' => $t['exclude'], 'boost' => $t['boost'],
                'quality_matters' => true,
            ] + $dims);
        }
        $other = collect($data['other'] ?? [])->map(fn ($o) => trim(mb_substr($o, 0, 60)))->filter()->unique(fn ($o) => mb_strtolower($o));
        foreach ($u->wishlistItems()->whereNull('kind')->get() as $item) {
            $keep = $other->contains(fn ($o) => mb_strtolower($o) === mb_strtolower($item->name));
            if ($item->active !== $keep) {
                $item->update(['active' => $keep]);
            }
        }
        foreach ($other as $name) {
            if (! $u->wishlistItems()->whereNull('kind')->whereRaw('lower(name) = ?', [mb_strtolower($name)])->exists()) {
                $u->wishlistItems()->create([
                    'name' => ucfirst($name), 'priority' => 2, 'is_guess' => false, 'active' => true,
                    'max_price' => (int) (round(150 * $scale / 10) * 10), 'queries' => [mb_strtolower($name)], 'quality_matters' => true,
                ]);
            }
        }
    }

    private static function inches(mixed $v): ?int
    {
        return is_numeric($v) && $v > 0 ? (int) round($v) : null;
    }
}
