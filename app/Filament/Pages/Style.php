<?php

namespace App\Filament\Pages;

use App\Models\Inspiration;
use App\Models\ListingFeedback;
use App\Models\Setting;
use App\Models\WishlistItem;
use App\Services\DesignImporter;
use App\Services\ListingScorer;
use App\Services\PreferenceLearner;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** The agreed look for the house, read from the design book, with a confirm step. */
class Style extends Page
{
    use \App\Filament\Concerns\OwnerOnly;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSwatch;

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Style';

    protected string $view = 'filament.pages.style';

    /** Rich's reference for the direction. */
    public const REFERENCES = [
        ['label' => "Rich's Pinterest pick", 'url' => 'https://www.pinterest.com/pin/497858933811848824/'],
    ];

    public static function getNavigationBadge(): ?string
    {
        return self::confirmedCurrent() ? null : 'Confirm';
    }

    public static function getNavigationBadgeColor(): ?string
    {
        return 'warning';
    }

    public function getTitle(): string
    {
        return DesignImporter::design()['style']['name'] ?? 'Style';
    }

    public static function confirmedCurrent(): bool
    {
        $c = Setting::get('style_confirmation');
        $d = DesignImporter::design();

        return $c && $d && ($c['version'] ?? null) === ($d['version'] ?? null) && ($c['updated'] ?? null) === ($d['updated'] ?? null);
    }

    protected function getViewData(): array
    {
        $d = DesignImporter::design() ?? [];
        $style = $d['style'] ?? [];

        return [
            'design' => $d,
            'style' => $style,
            'palette' => $d['palette'] ?? [],
            'materials' => $d['materials'] ?? [],
            'lighting' => $d['lighting'] ?? null,
            'fit' => ListingScorer::styleWords(),
            'references' => collect(self::REFERENCES)
                ->merge(collect($style['inspiration'] ?? [])->map(fn ($u) => ['label' => str_contains($u, '/pin/') ? 'Pinterest pin' : 'Pinterest board: '.str(rtrim($u, '/'))->afterLast('/')->replace('-', ' '), 'url' => $u]))
                ->unique('url')->values()->all(),
            'finishes' => collect($d['house_finishes'] ?? [])->reject(fn ($v, $k) => str_starts_with($k, '_'))->all(),
            'rules' => $d['rental_rules'] ?? [],
            'confirmation' => Setting::get('style_confirmation'),
            'confirmedCurrent' => self::confirmedCurrent(),
            'feedback' => array_reverse(Setting::get('style_feedback', [])),
            'gallery' => $this->gallery($d),
            'rentalScope' => (json_decode(@file_get_contents(database_path('seeders/data/style/manifest.json')) ?: '[]', true)['rental_scope'] ?? null),
            'learned' => PreferenceLearner::current(),
            'reasonLabels' => ListingFeedback::REASONS,
            'itemNames' => WishlistItem::pluck('name', 'slug')->all(),
        ];
    }

    /** Inspiration images grouped by room, in design-book room order, whole-house first. */
    private function gallery(array $design): array
    {
        // Headings use the floor plan's room names.
        $names = collect($design['rooms'] ?? [])->mapWithKeys(fn ($r) => [$r['id'] => DesignImporter::ROOM_MAP[$r['id']] ?? $r['name']])->all();
        if (isset($design['entry']['id'])) {
            $names[$design['entry']['id']] = DesignImporter::ROOM_MAP[$design['entry']['id']] ?? $design['entry']['name'];
        }
        $order = array_merge(['house'], array_keys($names));

        return Inspiration::whereNotNull('path')->orderBy('sort')->get()
            ->groupBy('room_key')
            ->sortBy(fn ($g, $k) => ($i = array_search($k, $order, true)) === false ? 99 : $i)
            ->map(fn ($g, $k) => [
                'name' => $k === 'house' ? 'Whole house' : ($names[$k] ?? Str::headline($k)),
                'images' => $g->map(fn ($i) => [
                    'src' => Storage::disk('public')->url($i->path),
                    'title' => $i->title, 'why' => $i->why, 'pin' => $i->pin_url,
                ])->all(),
            ])->values()->all();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('suggest')
                ->label('Suggest a change')
                ->icon('heroicon-m-chat-bubble-left-ellipsis')
                ->color('gray')
                ->schema([Textarea::make('note')->label('What should change?')->rows(4)->required()])
                ->action(function (array $data) {
                    $all = Setting::get('style_feedback', []);
                    $all[] = ['note' => $data['note'], 'at' => now()->toIso8601String(), 'version' => DesignImporter::design()['version'] ?? null];
                    Setting::put('style_feedback', $all);
                    Notification::make()->title('Noted. Claude will pick this up on the next design update.')->success()->send();
                }),
            Action::make('confirm')
                ->label(fn () => self::confirmedCurrent() ? 'Confirmed' : 'This is the look')
                ->icon('heroicon-m-check')
                ->disabled(fn () => self::confirmedCurrent() || ! DesignImporter::design())
                ->action(function () {
                    $d = DesignImporter::design();
                    Setting::put('style_confirmation', ['version' => $d['version'] ?? null, 'updated' => $d['updated'] ?? null, 'confirmed_at' => now()->toIso8601String()]);
                    Notification::make()->title('Style confirmed')->success()->send();
                }),
        ];
    }
}
