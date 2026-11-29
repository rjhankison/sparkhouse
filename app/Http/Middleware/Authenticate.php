<?php

namespace App\Http\Middleware;

use Filament\Http\Middleware\Authenticate as FilamentAuthenticate;

/** Filament's sign-in redirect, keeping ?brand=upthrift so a friend from an email sees the Upthrift sign-in. */
class Authenticate extends FilamentAuthenticate
{
    protected function redirectTo($request): ?string
    {
        $url = parent::redirectTo($request);

        return $url && $request->query('brand') === 'upthrift' ? $url.(str_contains($url, '?') ? '&' : '?').'brand=upthrift' : $url;
    }
}
