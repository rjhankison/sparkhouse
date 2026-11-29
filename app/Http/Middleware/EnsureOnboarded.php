<?php

namespace App\Http\Middleware;

use App\Filament\Pages\GetStarted;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;

/** Friends who haven't finished setup land on it first. */
class EnsureOnboarded
{
    public function handle(Request $request, Closure $next)
    {
        $u = $request->user();
        if ($u instanceof User && $u->needsOnboarding() && ! $request->routeIs('filament.admin.pages.get-started', 'filament.admin.auth.*')) {
            return redirect(GetStarted::getUrl());
        }

        return $next($request);
    }
}
