<?php

namespace App\Filament\Pages;

use App\Filament\Actions\SearchActions;
use Filament\Pages\Dashboard as BaseDashboard;

class Dashboard extends BaseDashboard
{
    /** Friends start on Swipe; the dashboard is about Rich's move. */
    public function mount(): void
    {
        if (! \App\Models\User::viewerIsOwner()) {
            $this->redirect(Swipe::getUrl());
        }
    }

    public static function shouldRegisterNavigation(): bool
    {
        return \App\Models\User::viewerIsOwner();
    }

    protected function getHeaderActions(): array
    {
        return [SearchActions::one(), SearchActions::all()];
    }
}
