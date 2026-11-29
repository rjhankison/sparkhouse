<?php

use App\Http\Controllers\ShareController;

// The Filament panel serves the whole site at /.

// Served by Laravel (not as a static file) so it gets the right content type everywhere.
Route::get('/manifest.webmanifest', fn () => response()->file(resource_path('pwa/manifest.webmanifest'), [
    'Content-Type' => 'application/manifest+json',
    'Cache-Control' => 'public, max-age=3600',
]))->name('pwa.manifest');

// Shared room pages for friends and family (no login). Finds are rate limited per link and per visitor.
Route::get('/share/{token}', [ShareController::class, 'show'])->where('token', '[A-Za-z0-9]{16,64}')->middleware('throttle:60,1')->name('share.show');
Route::post('/share/{token}/finds', [ShareController::class, 'store'])->where('token', '[A-Za-z0-9]{16,64}')->middleware('throttle:share-finds')->name('share.finds');
Route::get('/share/{token}/{room}', [ShareController::class, 'room'])->where(['token' => '[A-Za-z0-9]{16,64}', 'room' => '[a-z0-9-]+'])->middleware('throttle:60,1')->name('share.room');

// Sign-up from an invite link Rich sends a friend.
Route::get('/join/{token}', [\App\Http\Controllers\JoinController::class, 'show'])->where('token', '[A-Za-z0-9]{16,64}')->middleware('throttle:30,1')->name('join.show');
Route::post('/join/{token}', [\App\Http\Controllers\JoinController::class, 'store'])->where('token', '[A-Za-z0-9]{16,64}')->middleware('throttle:10,1')->name('join.store');
