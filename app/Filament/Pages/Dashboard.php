<?php

namespace App\Filament\Pages;

use App\Filament\Actions\SearchActions;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    protected function getHeaderActions(): array
    {
        return [SearchActions::one(), SearchActions::all()];
    }
}
