<?php

return [
    'address' => '2741 Spark St, Fitchburg WI',
    'early_access' => '2026-12-02',
    'move_in' => '2026-12-17',
    'timezone' => 'America/Chicago',

    'craigslist' => [
        'site' => env('CRAIGSLIST_SITE', 'https://madison.craigslist.org'),
        'postal' => '53711',
        'radius_miles' => 25,
        'delay_seconds' => (float) env('CRAIGSLIST_DELAY', 2.5),
    ],

    // Towns within an easy drive; the first six earn a "close by" bonus.
    'nearby_towns' => ['fitchburg', 'madison', 'verona', 'oregon', 'mcfarland', 'monona', 'middleton', 'stoughton', 'mount horeb', 'sun prairie', 'waunakee', 'cottage grove', 'dane'],

    // Push alerts only for strong matches; anything 2 below still shows in the app.
    'alert_score' => 7,
    'max_alerts_per_run' => 5,

    // The address your phone uses (your herd share URL), for links in alerts.
    'public_url' => env('SPARKHOUSE_PUBLIC_URL', env('APP_URL')),

    // In-app "Ask Claude" on swipe cards. Needs ANTHROPIC_API_KEY in .env; each question is billed.
    'chat' => [
        'model' => env('SPARKHOUSE_CHAT_MODEL', 'claude-opus-5-5'),
        'effort' => env('SPARKHOUSE_CHAT_EFFORT', 'low'),
        'daily_limit' => (int) env('SPARKHOUSE_CHAT_DAILY_LIMIT', 40),
        'max_photos' => 4,
        // Read through config (not env() in code) so it works with config:cache and tests can switch it off.
        'api_key' => env('ANTHROPIC_API_KEY'),
        'auth_token' => env('ANTHROPIC_AUTH_TOKEN'),
    ],

    'ntfy' => [
        'server' => env('NTFY_SERVER', 'https://ntfy.sh'),
        'topic' => env('NTFY_TOPIC'),
    ],
];
