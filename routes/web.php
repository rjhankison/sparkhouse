<?php

// The Filament panel serves the whole site at /.

// Served by Laravel (not as a static file) so it gets the right content type everywhere.
Route::get('/manifest.webmanifest', fn () => response()->file(resource_path('pwa/manifest.webmanifest'), [
    'Content-Type' => 'application/manifest+json',
    'Cache-Control' => 'public, max-age=3600',
]))->name('pwa.manifest');
