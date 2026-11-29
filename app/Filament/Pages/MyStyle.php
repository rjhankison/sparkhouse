<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Services\PreferenceLearner;
use App\Support\Catalog;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/**
 * A friend's style guide, built from their picks in setup and what their swipes taught:
 * the looks and colors they chose, the words that raise or lower a match, and their search.
 */
class MyStyle extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSwatch;

    protected static ?string $slug = 'my-style';

    protected static ?string $navigationLabel = 'My style guide';

    protected static ?string $title = 'Your style guide';

    protected static ?int $navigationSort = 3;

    protected string $view = 'filament.pages.my-style';

    public static function canAccess(): bool
    {
        return ! User::viewerIsOwner();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('recalibrate')->label('Recalibrate')->icon('heroicon-m-arrow-path')
                ->url(GetStarted::getUrl(['step' => 'form.style::data::wizard-step'])),
        ];
    }

    protected function getViewData(): array
    {
        $u = User::viewer();
        $style = $u->style ?? [];
        $items = $u->wishlistItems()->where('active', true)->orderBy('name')->get();

        return [
            'user' => $u,
            'styles' => collect($style['styles'] ?? [])->map(fn ($k) => Catalog::STYLES[$k] ?? null)->filter()->values(),
            'positive' => $style['positive'] ?? [],
            'negative' => $style['negative'] ?? [],
            'likes' => $style['likes'] ?? [],
            'avoid' => $style['avoid'] ?? [],
            'learned' => PreferenceLearner::current($u->id),
            'items' => $items,
            'budget' => ['thrifty' => 'Thrifty', 'middle' => 'Middle', 'more' => 'Room to spend'][$style['budget'] ?? 'middle'] ?? 'Middle',
        ];
    }
}
