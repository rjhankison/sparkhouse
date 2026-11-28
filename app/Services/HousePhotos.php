<?php

namespace App\Services;

use App\Models\Room;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Throwable;

/** Downloads the listing photos and floor plan once, stores them locally, and attaches them to rooms. */
class HousePhotos
{
    public static function manifestPath(): string
    {
        return database_path('seeders/data/house-photos.json');
    }

    /** Photos and documents for the House page: [{path, caption, rooms, unconfirmed, cover}] */
    public static function stored(): array
    {
        $m = json_decode(File::get(self::manifestPath()), true);

        return collect($m['photos'])->map(fn ($p) => $p + ['path' => "house/{$p['n']}.jpg"])
            ->filter(fn ($p) => Storage::disk('public')->exists($p['path']))->values()->all();
    }

    public static function floorPlanPath(): ?string
    {
        return Storage::disk('public')->exists('house/floor-plan.pdf') ? 'house/floor-plan.pdf' : null;
    }

    /** @return array{downloaded:int, skipped:int, failed:array<string>} */
    public function sync(bool $force = false): array
    {
        $m = json_decode(File::get(self::manifestPath()), true);
        $disk = Storage::disk('public');
        $done = 0;
        $skipped = 0;
        $failed = [];

        $get = function (string $url, string $path) use ($disk, $force, &$done, &$skipped, &$failed) {
            if (! $force && $disk->exists($path)) {
                $skipped++;

                return;
            }
            try {
                $res = Http::withHeaders(['User-Agent' => 'Mozilla/5.0 (Macintosh) Sparkhouse/1.0'])->timeout(30)->get($url);
                $res->throw();
                $disk->put($path, $res->body());
                $done++;
            } catch (Throwable $e) {
                $failed[] = basename($path).': '.$e->getMessage();
            }
        };

        foreach ($m['photos'] as $p) {
            $get(str_replace('{n}', (string) $p['n'], $m['url_template']), "house/{$p['n']}.jpg");
        }
        if (! empty($m['floor_plan_pdf'])) {
            $get($m['floor_plan_pdf'], 'house/floor-plan.pdf');
        }

        // Attach to rooms (rebuilt each time so captions stay in sync with the manifest).
        $byRoom = [];
        foreach ($m['photos'] as $p) {
            $path = "house/{$p['n']}.jpg";
            if (! $disk->exists($path)) {
                continue;
            }
            foreach ($p['rooms'] as $name) {
                $byRoom[$name][] = ['path' => $path, 'caption' => $p['caption'], 'unconfirmed' => (bool) ($p['unconfirmed'] ?? false)];
            }
        }
        foreach (Room::all() as $room) {
            $room->update(['photos' => $byRoom[$room->name] ?? null]);
        }

        return ['downloaded' => $done, 'skipped' => $skipped, 'failed' => $failed];
    }
}
