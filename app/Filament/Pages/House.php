<?php

namespace App\Filament\Pages;

use App\Models\Room;
use App\Services\HousePhotos;
use App\Support\PlanRooms;
use BackedEnum;
use Carbon\Carbon;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\Storage;

class House extends Page
{
    use \App\Filament\Concerns\OwnerOnly;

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
            'planImage' => Storage::disk('public')->exists('house/plan-page2.png') ? Storage::disk('public')->url('house/plan-page2.png') : null,
            'planRooms' => $this->planRooms(),
            'moveIn' => Carbon::parse(config('sparkhouse.move_in'))->format('D M j'),
            'early' => Carbon::parse(config('sparkhouse.early_access'))->format('D M j'),
        ];
    }

    /** The rooms as the floor plan labels them, with what's planned for each. */
    private function planRooms(): array
    {
        $rooms = Room::with('wishlistItems')->get()->keyBy('name');

        return collect(PlanRooms::ROOMS)->map(fn ($r, $name) => $r + [
            'name' => $name,
            'anchor' => PlanRooms::anchor($name),
            'items' => $rooms->get($name)?->wishlistItems->where('active', true)->map->label()->values()->all() ?? [],
        ])->values()->all();
    }

    public function getSubheading(): ?string
    {
        return 'Fitchburg, WI · Veridian Gramercy plan · 3 bed, 2.5 bath, 1,615 sq ft';
    }
}
