<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\Brand;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;

/** Keeps the Upthrift name on a friend's browser (and off Rich's). */
class RememberBrand
{
    public function handle(Request $request, Closure $next)
    {
        $u = $request->user();
        if (($u instanceof User && ! $u->isOwner()) || $request->query('brand') === 'upthrift' || $request->routeIs('join.*')) {
            Cookie::queue(Brand::COOKIE, '1', 60 * 24 * 365 * 5);
        } elseif ($u instanceof User && $u->isOwner() && $request->cookies->has(Brand::COOKIE)) {
            Cookie::queue(Cookie::forget(Brand::COOKIE));
        }

        return $next($request);
    }
}
