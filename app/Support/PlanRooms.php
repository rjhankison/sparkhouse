<?php

namespace App\Support;

use Illuminate\Support\Str;

/**
 * The rooms exactly as the Gramercy floor plan labels them (the plan on the House page, page 2),
 * plus the basement, which the plan doesn't draw. Every room name the app shows or suggests comes
 * from this list, and each links to that room on the House page.
 */
class PlanRooms
{
    public const ROOMS = [
        'Front Porch' => ['floor' => 'Main floor', 'size' => null, 'w' => null, 'd' => null],
        'Great Room' => ['floor' => 'Main floor', 'size' => '19\' 5" x 14\' 4"', 'w' => 233, 'd' => 172],
        'Dining' => ['floor' => 'Main floor', 'size' => '12\' 10" x 10\' 0"', 'w' => 154, 'd' => 120],
        'Kitchen' => ['floor' => 'Main floor', 'size' => '15\' 2" x 10\' 0"', 'w' => 182, 'd' => 120],
        'Laundry' => ['floor' => 'Main floor', 'size' => '9\' 0" x 5\' 1"', 'w' => 108, 'd' => 61],
        'Garage' => ['floor' => 'Main floor', 'size' => '20\' 0" x 20\' 0"', 'w' => 240, 'd' => 240],
        'Primary Suite' => ['floor' => 'Upstairs', 'size' => '12\' 0" x 13\' 10"', 'w' => 144, 'd' => 166],
        'Bedroom #2' => ['floor' => 'Upstairs', 'size' => '10\' 0" x 11\' 6"', 'w' => 120, 'd' => 138],
        'Bedroom #3' => ['floor' => 'Upstairs', 'size' => '10\' 0" x 11\' 1"', 'w' => 120, 'd' => 133],
        'Basement' => ['floor' => 'Basement', 'size' => null, 'w' => null, 'd' => null,
            'note' => 'Not drawn on the builder plan (the stairs say DOWN). Unfinished, with a framed office section, per the listing photo.'],
    ];

    /** Names the app used before it followed the plan, and the design book's own room names. */
    public const LEGACY = [
        'Kitchen and dining' => 'Kitchen',
        'Entry drop zone' => 'Laundry',
        'Bedroom 2 (kids)' => 'Bedroom #2',
        'Bedroom 3 (flex)' => 'Bedroom #3',
        "Kids' room (BR2)" => 'Bedroom #2',
        'Primary suite' => 'Primary Suite',
        'Primary bedroom' => 'Primary Suite',
        'Great room' => 'Great Room',
        'Bedroom 3' => 'Bedroom #3',
    ];

    /** @return array<int, string> */
    public static function names(): array
    {
        return array_keys(self::ROOMS);
    }

    public static function has(?string $name): bool
    {
        return $name !== null && array_key_exists($name, self::ROOMS);
    }

    /** The plan's name for a room, or null when it isn't a room on the plan. */
    public static function canonical(?string $name): ?string
    {
        if ($name === null) {
            return null;
        }

        return self::has($name) ? $name : (self::LEGACY[$name] ?? null);
    }

    /** "the Great Room", but "Bedroom #2" (a numbered room reads without "the"). */
    public static function the(string $name): string
    {
        return str_contains($name, '#') ? $name : "the {$name}";
    }

    public static function anchor(string $name): string
    {
        return 'room-'.Str::slug(str_replace('#', '', $name));
    }

    /** Link to the room on the House page. */
    public static function url(string $name): string
    {
        return '/house#'.self::anchor(self::canonical($name) ?? $name);
    }
}
