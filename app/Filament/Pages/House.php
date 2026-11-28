<?php

namespace App\Filament\Pages;

use App\Services\HousePhotos;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;

class House extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static ?int $navigationSort = 0;

    protected static ?string $title = '2741 Spark St';

    protected static ?string $navigationLabel = 'The house';

    protected string $view = 'filament.pages.house';

    protected function getViewData(): array
    {
        $photos = collect(HousePhotos::stored())->map(fn ($p) => $p + ['url' => Storage::disk('public')->url($p['path'])]);
        $plan = HousePhotos::floorPlanPath();

        return [
            'cover' => $photos->firstWhere('cover', true) ?? $photos->first(),
            'photos' => $photos,
            'planUrl' => $plan ? Storage::disk('public')->url($plan) : null,
            'moveIn' => \Carbon\Carbon::parse(config('sparkhouse.move_in'))->format('D M j'),
            'early' => \Carbon\Carbon::parse(config('sparkhouse.early_access'))->format('D M j'),
        ];
    }

    public function getSubheading(): ?string
    {
        return 'Fitchburg, WI · Veridian Gramercy plan · 3 bed, 2.5 bath, 1,615 sq ft';
    }
}
