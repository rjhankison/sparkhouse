<?php

namespace App\Services;

use App\Models\WishlistItem;
use App\Support\PlanRooms;
use Illuminate\Support\Str;

/**
 * Says which room a listing is for and what it would do there, using the design book's
 * to-scale layouts: the planned spot, its size, what sits next to it, and what to look for.
 */
class RoomSuggester
{
    /** @return array{room:?string, text:?string} */
    public function suggest(array $listing, WishlistItem $item): array
    {
        if (! $item->isOwners()) {
            return ['room' => null, 'text' => null]; // friends have no floor plan here
        }
        $slots = $this->slotsFor($item->slug);
        if (! $slots) {
            // Only rooms on the floor plan; never a made-up area.
            $room = PlanRooms::canonical($item->room?->name);

            return [
                'room' => $room,
                'text' => $room ? trim('For '.PlanRooms::the($room).'. '.Str::of($item->notes ?? '')->before('. ')->finish('.')) : null,
            ];
        }

        $text = mb_strtolower($listing['title'].' '.($listing['body'] ?? ''));
        $slot = collect($slots)->sortByDesc(fn ($s) => $this->overlap($text, $s['slot']))->first();
        $s = $slot['slot'];
        $roomName = DesignImporter::ROOM_MAP[$slot['room']['id']] ?? PlanRooms::canonical($item->room?->name);

        $parts = [];
        $sentence = 'Use it as the '.self::label($s['name']);
        if ($near = $this->nearest($slot['room'], $s)) {
            $sentence .= ', '.$near;
        }
        $parts[] = $sentence.'.';
        if (! empty($s['size'])) {
            $parts[] = 'The spot is planned for '.$s['size'].'.';
        }
        if (! empty($s['note'])) {
            $parts[] = Str::of($s['note'])->before('. ')->finish('.')->toString();
        } elseif (! empty($s['look_for'])) {
            $parts[] = 'Look for '.$s['look_for'].'.';
        }
        if (! empty($slot['room']['intent'])) {
            $parts[] = 'Goal for the room: '.Str::lcfirst($slot['room']['intent']).'.';
        }

        return ['room' => $roomName, 'text' => implode(' ', $parts)];
    }

    /** @return array<int, array{room:array, slot:array}> */
    private function slotsFor(string $slug): array
    {
        $design = DesignImporter::design();
        if (! $design) {
            return [];
        }
        $out = [];
        foreach ($design['rooms'] ?? [] as $room) {
            foreach ($room['items'] ?? [] as $i) {
                if (($i['wishlist_id'] ?? null) === $slug) {
                    $out[] = ['room' => $room, 'slot' => $i];
                }
            }
        }
        $entry = $design['entry'] ?? null;
        if ($entry && ($entry['wishlist_id'] ?? null) === $slug) {
            $out[] = ['room' => $entry, 'slot' => [
                'name' => 'cubby bench and hooks', 'size' => ($entry['width_in'] ?? 48).'" wide',
                'note' => collect($entry['parts'] ?? [])->pluck('note')->filter()->first() ? 'One cubby and one low hook per kid, with your key hook up high' : null,
                'look_for' => $entry['look_for'] ?? null,
            ]];
        }

        return $out;
    }

    private function overlap(string $text, array $slot): int
    {
        $words = fn (string $s) => collect(preg_split('/[^a-z]+/', mb_strtolower($s)))
            ->filter(fn ($w) => strlen($w) > 3 && ! in_array($w, ['solid', 'wood', 'with', 'kids', 'each', 'plan', 'herman', 'miller', 'steelcase'], true))->unique();
        $hits = fn ($ws) => $ws->filter(fn ($w) => str_contains($text, $w))->count();

        // The piece's own name counts far more than its shopping notes.
        $head = Str::afterLast(self::label($slot['name']), ' '); // "projector screen" -> "screen"
        $headBonus = strlen($head) > 3 && str_contains($text, rtrim($head, 's')) ? 2 : 0;

        return 3 * $hits($words($slot['name'])) + $hits($words($slot['look_for'] ?? '')) + $headBonus;
    }

    public static function label(string $name): string
    {
        $n = preg_replace('/\s*\(.*?\)\s*/', ' ', $name);
        $n = preg_replace('/,\s*\d.*$/', '', $n);   // "Sofa, 3-seat" -> "Sofa"
        $n = preg_replace('/\s+\d+x\d+\b/', '', $n); // "Stall mats 3x2" -> "Stall mats"

        return Str::lcfirst(trim(preg_replace('/\s+/', ' ', $n)));
    }

    /** "next to the coffee table" from the closest other planned piece. */
    private function nearest(array $room, array $slot): ?string
    {
        if (! isset($slot['x'], $slot['y'])) {
            return null;
        }
        $cx = $slot['x'] + ($slot['w'] ?? 0) / 2;
        $cy = $slot['y'] + ($slot['d'] ?? 0) / 2;
        $other = collect($room['items'] ?? [])
            ->filter(fn ($i) => isset($i['x'], $i['y']) && $i['name'] !== $slot['name'] && ! in_array($i['kind'] ?? '', ['floor', 'zone', 'rug'], true))
            ->sortBy(fn ($i) => hypot($i['x'] + ($i['w'] ?? 0) / 2 - $cx, $i['y'] + ($i['d'] ?? 0) / 2 - $cy))
            ->first();

        return $other ? 'next to the '.self::label($other['name']) : null;
    }
}
