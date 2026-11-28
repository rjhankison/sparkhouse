<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/** Push notifications to the ntfy phone app (https://ntfy.sh). No account needed. */
class Ntfy
{
    public function enabled(): bool
    {
        return filled(config('sparkhouse.ntfy.topic'));
    }

    public function send(string $title, string $body, ?string $click = null, string $tags = 'couch_and_lamp', string $priority = 'default', ?string $attach = null, ?string $roomUrl = null): void
    {
        if (! $this->enabled()) {
            Log::info('ntfy topic not set; skipped push', ['title' => $title]);

            return;
        }
        $headers = [
            'Title' => mb_convert_encoding(mb_substr($title, 0, 200), 'ISO-8859-1', 'UTF-8'),
            'Tags' => $tags,
            'Priority' => $priority,
        ];
        if ($click) {
            $headers['Click'] = $click;
            $headers['Actions'] = "view, Open listing, {$click}";
        }
        if ($roomUrl) {
            // A second button that opens the room on the House page's floor plan.
            $headers['Actions'] = ltrim(($headers['Actions'] ?? '').'; view, See the room, '.$roomUrl, '; ');
        }
        if ($attach) {
            $headers['Attach'] = $attach; // ntfy shows the listing photo in the notification
        }
        $url = rtrim(config('sparkhouse.ntfy.server'), '/').'/'.config('sparkhouse.ntfy.topic');
        Http::withHeaders($headers)->withBody($body, 'text/plain')->timeout(20)->post($url)->throw();
    }
}
