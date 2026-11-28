<?php

namespace App\Http\Responses;

use App\Filament\Pages\Swipe;
use Filament\Auth\Http\Responses\Contracts\LoginResponse as Responsable;
use Filament\Facades\Filament;
use Illuminate\Http\RedirectResponse;
use Livewire\Features\SupportRedirects\Redirector;

/** Phones land on Swipe after signing in; desktops keep the dashboard. A deep link still wins. */
class LoginResponse implements Responsable
{
    public function toResponse($request): RedirectResponse|Redirector
    {
        $home = rtrim(Filament::getUrl(), '/');
        $intended = rtrim((string) session()->get('url.intended'), '/');

        if (self::isPhone((string) $request->userAgent()) && ($intended === '' || $intended === $home)) {
            session()->forget('url.intended');

            return redirect()->to(Swipe::getUrl());
        }

        return redirect()->intended(Filament::getUrl());
    }

    public static function isPhone(string $ua): bool
    {
        return (bool) preg_match('/iPhone|iPod|Android.+Mobile|Mobile Safari|Windows Phone/i', $ua);
    }
}
