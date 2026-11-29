<?php

namespace App\Providers;

use App\Http\Responses\LoginResponse;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(\Filament\Auth\Http\Responses\Contracts\LoginResponse::class, LoginResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Navigation progress bar in the house palette (pwa/loading.blade.php adds the gradient).
        config(['livewire.navigate.progress_bar_color' => '#1d6b52']);

        // Shared room pages: at most 10 finds an hour per link, and 20 an hour from one visitor.
        RateLimiter::for('share-finds', fn (Request $request) => [
            Limit::perHour(10)->by('link:'.$request->route('token')),
            Limit::perHour(20)->by('ip:'.$request->ip()),
        ]);
    }
}
