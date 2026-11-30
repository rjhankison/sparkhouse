<?php

namespace App\Services;

use App\Models\Piece;
use App\Models\Room;
use App\Models\WishlistExample;
use App\Models\WishlistItem;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Imports the design book (spark-design.json + optional room images) into the Rooms:
 * to-scale layouts, palette, materials, a generated style guide, and images.
 */
class DesignImporter
{
    public const MARKER = '<!-- imported from spark-design.json; edits here are replaced on the next import -->';

    /** Design-book room ids => rooms as the floor plan labels them (App\Support\PlanRooms). */
    public const ROOM_MAP = [
        'great-room' => 'Great Room',
        'kitchen' => 'Kitchen',
        'dining' => 'Dining',
        // The drop zone goes in the back hall by the laundry, where the kids come in from the garage.
        'entry' => 'Laundry',
        'kids' => 'Bedroom #2',
        'br3' => 'Bedroom #3',
        'primary' => 'Primary Suite',
        'basement' => 'Basement',
        'garage' => 'Garage',
    ];

    public static function storedDesignPath(): string
    {
        return storage_path('app/design/spark-design.json');
    }

    /** The current design book, or null if none imported yet. */
    public static function design(): ?array
    {
        $p = self::storedDesignPath();

        return is_file($p) ? json_decode(file_get_contents($p), true) : null;
    }

    /** @return array{rooms:int, images:int, unmatched:array<string>} */
    public function import(string $jsonPath, ?string $imagesDir = null): array
    {
        $design = json_decode(File::get($jsonPath), true, flags: JSON_THROW_ON_ERROR);
        File::ensureDirectoryExists(dirname(self::storedDesignPath()));
        File::copy($jsonPath, self::storedDesignPath());

        $hex = collect($design['palette'] ?? [])->keyBy('token')->map(fn ($p) => $p['hex']);
        $materials = collect($design['materials'] ?? [])->pluck('name')->all();
        $style = $design['style'] ?? [];

        $sources = collect($design['rooms'] ?? []);
        if (isset($design['entry']['id'])) {
            $sources->push($design['entry']);
        }

        $byRoom = [];
        $unmatched = [];
        foreach ($sources as $src) {
            $name = self::ROOM_MAP[$src['id']] ?? null;
            if (! $name) {
                $unmatched[] = $src['id'];

                continue;
            }
            $byRoom[$name][] = $src;
        }

        $count = 0;
        foreach ($byRoom as $roomName => $srcs) {
            $room = Room::firstOrCreate(['name' => $roomName], ['sort' => Room::max('sort') + 1, 'ideas' => []]);
            $palette = collect($srcs)->flatMap(fn ($s) => $s['palette'] ?? [])->unique()
                ->map(fn ($t) => $hex[$t] ?? null)->filter()->values()->all();

            $layouts = collect($srcs)->map(fn ($s) => [
                'key' => $s['id'],
                'title' => $s['name'],
                'elevation' => (bool) ($s['elevation'] ?? false),
                'width_in' => $s['width_in'] ?? null,
                'depth_in' => $s['depth_in'] ?? ($s['height_in'] ?? null),
                'openings' => $s['openings'] ?? [],
                'items' => $s['items'] ?? ($s['parts'] ?? []),
                'notes' => $s['notes'] ?? [],
                'intent' => $s['intent'] ?? null,
                'guess' => (bool) ($s['guess'] ?? true),
            ])->values()->all();

            $updates = [
                // Reviewed once Rich has walked through it; a room built from several design blocks needs one of them reviewed.
                'reviewed' => collect($srcs)->contains(fn ($s) => ! empty($s['reviewed'])),
                'design_keys' => collect($srcs)->pluck('id')->all(),
                'layouts' => $layouts,
                'palette' => $palette ?: $room->palette,
                'materials' => $room->materials ?: $materials,
            ];
            if (blank($room->style_guide) || str_starts_with($room->style_guide, self::MARKER)) {
                $updates['style_guide'] = $this->styleGuide($style, $srcs);
            }
            $room->update($updates);
            $count++;
        }

        $images = $imagesDir && is_dir($imagesDir) ? $this->importImages($imagesDir) : 0;

        $pieces = $this->importPieces($design);
        $examples = $this->importExamples($design);

        return ['rooms' => $count, 'images' => $images, 'unmatched' => $unmatched, 'pieces' => $pieces, 'examples' => $examples, 'picks' => $this->downloadPicks($design)];
    }

    /**
     * One piece per code on the plans, linked to the wishlist items that shop for it: the design
     * book's wishlist_id, plus any "codes" listed on items in database/seeders/data/wishlist.json.
     * Links Rich made by hand are kept.
     */
    private function importPieces(array $design): int
    {
        $byCode = [];
        $sources = collect($design['rooms'] ?? [])->map(fn ($r) => [$r['id'], array_merge($r['items'] ?? [], $r['extras'] ?? [])]);
        if (! empty($design['entry']['code'])) {
            $sources->push([$design['entry']['id'], [$design['entry']]]);
        }
        foreach ($sources as [$roomKey, $items]) {
            foreach ($items as $i) {
                if (empty($i['code'])) {
                    continue;
                }
                $byCode[$i['code']]['room'] ??= self::ROOM_MAP[$roomKey] ?? null;
                $byCode[$i['code']]['items'][] = $i;
            }
        }

        $seedPath = database_path('seeders/data/wishlist.json');
        $seedCodes = is_file($seedPath) ? collect(json_decode(File::get($seedPath), true)['items'] ?? [])
            ->filter(fn ($i) => ! empty($i['codes']))->mapWithKeys(fn ($i) => [$i['id'] => $i['codes']])->all() : [];

        $roomIds = Room::pluck('id', 'name');
        $slugs = WishlistItem::pluck('id', 'slug');
        $order = collect(array_keys($byCode))->sortBy(fn ($c) => (array_search($byCode[$c]['room'], array_values(self::ROOM_MAP), true) ?: 0).'-'.Piece::sortKey($c))->values()->flip();

        $holdChanged = [];
        foreach ($byCode as $code => $g) {
            $items = $g['items'];
            $main = collect($items)->first(fn ($i) => ! empty($i['look_for'])) ?? $items[0];
            $piece = Piece::updateOrCreate(['code' => $code], [
                'room_id' => $roomIds[$g['room']] ?? null,
                'name' => count($items) > 1 ? self::commonName(array_column($items, 'name')) : $items[0]['name'],
                'parts' => count($items) > 1 ? collect($items)->map(fn ($i) => ['name' => $i['name'], 'size' => $i['size'] ?? null, 'w' => $i['w'] ?? null, 'd' => $i['d'] ?? null])->all() : null,
                'size' => count($items) > 1 ? null : ($items[0]['size'] ?? null),
                'width_in' => $main['w'] ?? null, 'depth_in' => $main['d'] ?? null,
                'look_for' => $main['look_for'] ?? null, 'budget' => $main['thrift_budget_usd'] ?? null,
                'note' => collect($items)->pluck('note')->filter()->unique()->implode(' ') ?: ($main['location_note'] ?? null),
                'sort' => $order[$code],
                'deferred' => collect($items)->pluck('deferred')->filter()->first(),
            ]);
            if ($piece->wasChanged('deferred') || ($piece->wasRecentlyCreated && $piece->deferred)) {
                $holdChanged[] = $piece->id;
            }
            $ids = collect($items)->pluck('wishlist_id')->filter()
                ->merge(collect($seedCodes)->filter(fn ($codes) => in_array($code, $codes, true))->keys())
                ->unique()->map(fn ($slug) => $slugs[$slug] ?? null)->filter()->values();
            $piece->wishlistItems()->wherePivot('from_design', true)->whereNotIn('wishlist_items.id', $ids)->detach();
            $piece->wishlistItems()->syncWithoutDetaching($ids->mapWithKeys(fn ($id) => [$id => ['from_design' => true]])->all());
        }
        Piece::whereNotIn('code', array_keys($byCode))->delete();
        // Codes put on hold (or back) pause or resume the searches that only shop for them.
        WishlistItem::whereHas('pieces', fn ($q) => $q->whereIn('pieces.id', $holdChanged))->get()->each(fn ($i) => Piece::syncItemActive($i));
        WishlistExample::whereNull('piece_id')->whereNotNull('code')->get()->each->save();

        return count($byCode);
    }

    /** "L sectional: main run", "L sectional: return" => "L sectional"; different parts keep the first part's name (the parts are listed below it). */
    private static function commonName(array $names): string
    {
        // Split on ": " only, so sizes like (16:9) stay whole.
        $heads = array_unique(array_map(fn ($n) => trim(Str::before($n, ': ')), $names));

        return count($heads) === 1 ? $heads[0] : $names[0];
    }

    /** The design book's top-level examples (Pinterest looks per code). Ones dropped from the book are removed. */
    private function importExamples(array $design): int
    {
        $itemWishlist = collect($design['rooms'] ?? [])->flatMap(fn ($r) => array_merge($r['items'] ?? [], $r['extras'] ?? []))
            ->filter(fn ($i) => ! empty($i['code']) && ! empty($i['wishlist_id']))
            ->groupBy('code')->map(fn ($g) => $g->pluck('wishlist_id', 'id'));
        $slugs = WishlistItem::pluck('id', 'slug');
        $keep = [];
        foreach ($design['examples'] ?? [] as $e) {
            if (empty($e['id']) || empty($e['code']) || empty($e['image_url'])) {
                continue;
            }
            $map = $itemWishlist[$e['code']] ?? collect();
            $slug = $map[$e['item_id'] ?? ''] ?? $map->first();
            $why = (string) ($e['why'] ?? '');
            // New suggestions wait for Rich's Keep or Skip; a re-import never changes his answer.
            $ex = WishlistExample::firstOrNew(['design_id' => $e['id']]);
            $ex->status ??= 'suggested';
            $ex->fill([
                'code' => $e['code'], 'piece_id' => Piece::where('code', $e['code'])->value('id'),
                'wishlist_item_id' => $slug ? ($slugs[$slug] ?? null) : null,
                'source' => $e['source'] ?? 'pinterest', 'url' => $e['source_url'] ?? null,
                'store' => ($e['source'] ?? 'pinterest') === 'pinterest' ? 'Pinterest' : Examples::storeName($e['source_url'] ?? ''),
                'title' => Str::limit($why ?: 'Design book example', 250, ''), 'image_url' => $e['image_url'],
                'words' => Examples::lookWords($why), 'notes' => $e['note'] ?? null,
            ])->save();
            $keep[] = $e['id'];
            // A pick Rich chose earlier from the same image is now this example, kept.
            if (WishlistExample::whereNull('design_id')->where('source', 'pick')->where('image_url', $e['image_url'])->delete()) {
                $ex->update(['status' => 'kept']);
            }
        }
        WishlistExample::whereNotNull('design_id')->whereNotIn('design_id', $keep)->delete();

        return count($keep);
    }

    /** Where a Pinterest pick's image is kept, so it shows even if Pinterest is slow or the pin goes away. */
    public static function pickPath(string $imageUrl): string
    {
        return 'picks/'.md5($imageUrl).'.jpg';
    }

    /** Saves each item's Pinterest pick images once. Returns how many are stored. */
    private function downloadPicks(array $design): int
    {
        $n = 0;
        $items = collect($design['rooms'] ?? [])->flatMap(fn ($r) => array_merge($r['items'] ?? [], $r['extras'] ?? []));
        foreach ($items->flatMap(fn ($i) => $i['examples'] ?? [])->merge($design['examples'] ?? [])->unique('image_url') as $p) {
            $url = $p['image_url'] ?? null;
            if (! $url) {
                continue;
            }
            $path = self::pickPath($url);
            if (! Storage::disk('public')->exists($path)) {
                try {
                    $res = Http::timeout(15)->get($url);
                    if ($res->successful() && str_starts_with((string) $res->header('Content-Type'), 'image/')) {
                        Storage::disk('public')->put($path, $res->body());
                    }
                } catch (\Throwable) {
                }
            }
            $n += Storage::disk('public')->exists($path) ? 1 : 0;
        }

        return $n;
    }

    private function styleGuide(array $style, array $srcs): string
    {
        $md = [self::MARKER, ''];
        if ($style) {
            $md[] = '**'.($style['name'] ?? 'Style').'**'.(! empty($style['guess']) ? ' _(first pass, a guess)_' : '');
            $md[] = '';
            $md[] = $style['summary'] ?? '';
            $md[] = '';
        }
        foreach ($srcs as $s) {
            $md[] = '### '.$s['name'];
            if (! empty($s['intent'])) {
                $md[] = '_'.$s['intent'].'_';
            }
            $md[] = '';
            foreach ((array) ($s['notes'] ?? []) as $n) {
                $md[] = '- '.$n;
            }
            $look = collect($s['items'] ?? [])->filter(fn ($i) => ! empty($i['look_for']))
                ->map(fn ($i) => '- **'.$i['name'].'**'.(isset($i['size']) ? ' ('.$i['size'].')' : '').': '.$i['look_for'].(isset($i['thrift_budget_usd']) ? ', up to $'.$i['thrift_budget_usd'] : ''));
            if (! empty($s['look_for'])) {
                $look->prepend('- **'.$s['name'].'**: '.$s['look_for'].(isset($s['thrift_budget_usd']) ? ', up to $'.$s['thrift_budget_usd'] : ''));
            }
            if ($look->isNotEmpty()) {
                $md[] = '';
                $md[] = '**What to look for**';
                $md[] = '';
                array_push($md, ...$look->all());
            }
            $md[] = '';
        }

        return trim(implode("\n", $md));
    }

    /**
     * Copies room images. With a manifest.json (from the design book export) it takes each room's
     * card and plan SVG; otherwise it matches files named after a room id (great-room.png, kids-2.jpg).
     * Re-exports to the same filenames simply overwrite.
     */
    private function importImages(string $dir): int
    {
        $n = 0;
        $manifestPath = $dir.'/manifest.json';
        if (is_file($manifestPath)) {
            $manifest = json_decode(File::get($manifestPath), true);
            if (! empty($manifest['moodboard']) && is_file($dir.'/'.$manifest['moodboard'])) {
                Storage::disk('public')->put('style/'.$manifest['moodboard'], File::get($dir.'/'.$manifest['moodboard']));
                $n++;
            }
            $perRoom = [];
            foreach ($manifest['rooms'] ?? [] as $id => $files) {
                $roomName = self::ROOM_MAP[$id] ?? null;
                if (! $roomName) {
                    continue;
                }
                foreach (['card', 'plan_svg'] as $kind) {
                    $file = $files[$kind] ?? null;
                    if ($file && is_file($dir.'/'.$file)) {
                        Storage::disk('public')->put('style/'.$file, File::get($dir.'/'.$file));
                        $perRoom[$roomName][] = 'style/'.$file;
                        $n++;
                    }
                }
            }
            foreach ($perRoom as $roomName => $paths) {
                $room = Room::where('name', $roomName)->first();
                $room?->update(['style_images' => collect($paths)->merge($room->style_images ?? [])->unique()->values()->all()]);
            }

            return $n;
        }

        $files = collect(File::files($dir))->filter(fn ($f) => in_array(strtolower($f->getExtension()), ['png', 'jpg', 'jpeg', 'webp', 'gif', 'svg']))
            ->sortBy(fn ($f) => $f->getFilename());
        foreach ($files as $f) {
            $base = Str::slug(pathinfo($f->getFilename(), PATHINFO_FILENAME));
            $key = collect(array_keys(self::ROOM_MAP))->sortByDesc(fn ($k) => strlen($k))->first(fn ($k) => str_starts_with($base, $k));
            $room = $key ? Room::where('name', self::ROOM_MAP[$key])->first()
                : Room::all()->first(fn ($r) => str_starts_with($base, Str::slug($r->name)));
            if (! $room) {
                continue;
            }
            $path = 'style/'.$f->getFilename();
            Storage::disk('public')->put($path, File::get($f->getPathname()));
            $room->update(['style_images' => collect($room->style_images ?? [])->push($path)->unique()->values()->all()]);
            $n++;
        }

        return $n;
    }
}
