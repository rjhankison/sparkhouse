<?php

namespace App\Console\Commands;

use App\Models\Inspiration;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class ImportInspiration extends Command
{
    protected $signature = 'sparkhouse:import-inspiration {--dir= : Folder with manifest.json (default database/seeders/data/style)}';

    protected $description = 'Load the Pinterest inspiration gallery for the Style page and save the images locally';

    public function handle(): int
    {
        $dir = $this->option('dir') ?: database_path('seeders/data/style');
        $manifest = $dir.'/manifest.json';
        if (! is_file($manifest)) {
            $this->warn("No inspiration manifest at {$manifest}");

            return self::SUCCESS;
        }
        $images = json_decode(File::get($manifest), true)['images'] ?? [];
        $disk = Storage::disk('public');
        $saved = 0;
        $failed = 0;
        $keep = [];

        foreach ($images as $i => $img) {
            $key = $img['image_url'] ?? $img['file'] ?? null;
            if (! $key) {
                continue;
            }
            $ext = strtolower(pathinfo(parse_url($key, PHP_URL_PATH) ?? $key, PATHINFO_EXTENSION)) ?: 'jpg';
            $path = 'inspiration/'.substr(md5($key), 0, 16).'.'.(in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif']) ? $ext : 'jpg');

            if (! $disk->exists($path)) {
                try {
                    if (! empty($img['file']) && is_file($dir.'/'.$img['file'])) {
                        $disk->put($path, File::get($dir.'/'.$img['file']));
                    } elseif (! empty($img['image_url'])) {
                        $res = Http::withHeaders(['User-Agent' => 'Mozilla/5.0 (Macintosh) Sparkhouse/1.0'])->timeout(30)->get($img['image_url']);
                        $res->throw();
                        $disk->put($path, $res->body());
                    }
                    $saved++;
                } catch (Throwable $e) {
                    $failed++;
                    $this->warn(Str::limit($key, 80).': '.$e->getMessage());
                }
            }

            $row = Inspiration::updateOrCreate(
                ['room_key' => $img['room'] ?? 'house', 'image_url' => $key],
                [
                    'title' => $img['title'] ?? null,
                    'why' => $img['why'] ?? null,
                    'pin_url' => $img['pin_url'] ?? $img['source_url'] ?? null,
                    'path' => $disk->exists($path) ? $path : null,
                    'sort' => $i,
                ],
            );
            $keep[] = $row->id;
        }
        $gone = Inspiration::whereNotIn('id', $keep)->get();
        foreach ($gone as $old) {
            if ($old->path && ! Inspiration::where('path', $old->path)->whereKeyNot($old->id)->exists()) {
                \Illuminate\Support\Facades\Storage::disk('public')->delete($old->path);
            }
            $old->delete();
        }
        $this->line("Removed {$gone->count()} no longer in the manifest.");
        $this->info("Inspiration: {$saved} images saved, {$failed} failed, ".count($keep).' in the gallery.');

        return self::SUCCESS;
    }
}
