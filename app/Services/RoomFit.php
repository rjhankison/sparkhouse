<?php

namespace App\Services;

use App\Models\WishlistItem;
use App\Support\Dim;
use App\Support\PlanRooms;

/**
 * Checks a listing's size against the house: the planned spot in the design book's to-scale
 * layouts, the room itself, and the doors and stairs it has to get through on the way in.
 *
 * @phpstan-type Fit array{status:string, label:string, notes:array<string>, slot:?string, room:?string}
 */
class RoomFit
{
    /** Interior door widths are from the Gramercy plan; the basement door is not drawn, so it's a guess. */
    public const FRONT_DOOR = 36;

    public const BASEMENT_DOOR = 30;

    /** Things that come apart for moving, so doors and stairs don't limit them. */
    private const KNOCKDOWN = '/\b(bunk|bed ?frame|loft bed|daybed|trundle|disassembl\w*|comes apart|knock[- ]?down|flat[- ]?pack|modular|sectional pieces|rug|mat|mats|tiles?|flooring|rack|shelving unit|cubbies?)\b/';

    /**
     * Sizes in a listing as width, depth and height in inches, using labels where given
     * (84"W x 36"D x 33"H, "36 deep", "Width: 60"), else W x D x H order.
     *
     * @return array{w:?int, d:?int, h:?int, all:array<int>}
     */
    public static function measure(string $text): array
    {
        $t = str_replace(['×', '”', '″', '’’'], ['x', '"', '"', '"'], mb_strtolower($text));
        $num = '(\d{2,3}(?:\.\d+)?)';
        $out = ['w' => null, 'd' => null, 'h' => null];
        $label = fn (string $l) => match (true) {
            in_array($l, ['w', 'wide', 'width', 'l', 'long', 'length'], true) => 'w',
            in_array($l, ['d', 'deep', 'depth'], true) => 'd',
            default => 'h',
        };
        // 84"W, 84 in wide, 84 inches long
        preg_match_all('/'.$num.'\s*(?:"|in\.?|inch(?:es)?)?\s*(w|wide|width|l|long|length|d|deep|depth|h|high|tall|height)\b/', $t, $m, PREG_SET_ORDER);
        // Width: 84, W 84
        preg_match_all('/\b(width|length|depth|height|w|l|d|h)\s*[:=]?\s*'.$num.'\s*(?:"|in\b|inch)/', $t, $m2, PREG_SET_ORDER);
        foreach ($m as $x) {
            $out[$label($x[2])] ??= (int) round($x[1]);
        }
        foreach ($m2 as $x) {
            $out[$label($x[1])] ??= (int) round($x[2]);
        }
        if (! $out['w'] && ! $out['d']) {
            $sorted = ListingScorer::dimensions($text);
            if (preg_match('/'.$num.'\s*(?:"|in\b|inches)?\s*x\s*'.$num.'\s*(?:"|in\b|inches)?(?:\s*x\s*'.$num.')?/', $t, $x)) {
                $out['w'] = (int) round($x[1]);
                $out['d'] = (int) round($x[2]);
                $out['h'] = isset($x[3]) ? (int) round($x[3]) : $out['h'];
            } elseif ($sorted) {
                $out['w'] = $sorted[0];
            }
        }
        // Width is the longer side of the footprint.
        if ($out['w'] && $out['d'] && $out['d'] > $out['w']) {
            [$out['w'], $out['d']] = [$out['d'], $out['w']];
        }
        $out['all'] = array_values(array_filter([$out['w'], $out['d'], $out['h']]));

        return $out;
    }

    /** @return Fit */
    public function check(string $text, WishlistItem $item): array
    {
        $size = self::measure($text);
        $slots = self::slotsFor($item->slug);
        $big = $slots ? max(array_map(fn ($s) => max($s['slot']['w'], $s['slot']['d']), $slots)) : ($item->max_length_in ?? 0);

        if (! $size['w']) {
            return $big >= 30
                ? $this->result('unknown', 'No size listed', ['Ask the seller for width, depth and height.'])
                : $this->result('unknown', 'Size not needed', []);
        }
        // Flooring and other area items are bought by the piece; skip fit.
        if (str_contains($item->slug, 'flooring') || ($slots && $big < 24)) {
            return $this->result('unknown', 'Size not needed', []);
        }

        $long = $size['w'];
        $short = $size['d'];
        $dims = Dim::size($long, $short).($size['h'] ? ', '.Dim::ft($size['h']).' tall' : '');

        if (! $slots) {
            if ($item->max_length_in && $long > $item->max_length_in) {
                return $this->result('too_big', 'Too big', ["{$dims}; the spot allows ".Dim::ft($item->max_length_in).'.']);
            }
            if ($item->max_width_in && $short && $short > $item->max_width_in) {
                return $this->result('too_big', 'Too deep', ["{$dims}; the spot allows ".Dim::ft($item->max_width_in).' deep.']);
            }
            if ($item->max_height_in && $size['h'] && $size['h'] > $item->max_height_in) {
                return $this->result('too_big', 'Too tall', ["{$dims}; the spot allows ".Dim::ft($item->max_height_in).' tall.']);
            }

            return $item->max_length_in || $item->max_width_in || $item->max_height_in ? $this->result('fits', 'Fits', ["{$dims} fits the spot."]) : $this->result('unknown', $item->isOwners() ? 'No planned spot' : 'No size limit set', ["{$dims}"]);
        }

        // Best of the planned spots for this item.
        $best = null;
        foreach ($slots as $s) {
            $r = $this->againstSlot($long, $short, $s);
            if (! $best || $r['rank'] < $best['rank']) {
                $best = $r;
            }
        }
        $notes = [$best['note']];
        $status = $best['status'];

        if ($status !== 'too_big') {
            foreach ($this->path($best['room'], $size, $text) as $warn) {
                $notes[] = $warn;
                $status = 'tight';
            }
        }

        $label = match ($status) {
            'fits' => 'Fits '.$best['roomName'],
            'tight' => 'Tight fit',
            default => 'Too big for '.$best['roomName'],
        };

        return $this->result($status, $label, $notes, $best['slotName'], $best['roomName']);
    }

    private function againstSlot(int $long, ?int $short, array $s): array
    {
        $room = $s['room'];
        $slot = $s['slot'];
        $sl = max($slot['w'], $slot['d']);
        $ss = min($slot['w'], $slot['d']);
        $roomLong = max($room['width_in'] ?? 0, $room['depth_in'] ?? 0);
        $roomShort = min($room['width_in'] ?? 0, $room['depth_in'] ?? 0);
        $name = RoomSuggester::label($slot['name']);
        $roomName = DesignImporter::ROOM_MAP[$room['id']] ?? PlanRooms::canonical($room['name'] ?? null) ?? 'the room';
        $spot = "the {$name} spot (".Dim::feet($sl, $ss).')';
        $size = Dim::size($long, $short);

        $within = fn (float $f, int $pad) => $long <= $sl * $f + $pad && (! $short || $short <= $ss * $f + $pad);

        [$status, $rank, $note] = match (true) {
            $within(1.0, 4) => ['fits', 0, "{$size} fits {$spot} in ".PlanRooms::the($roomName).'.'],
            $within(1.15, 6) => ['tight', 1, "{$size} is a bit over {$spot}; still workable."],
            // Room minus a 36" walkway on one side.
            $roomLong && $long <= min($roomLong - 12, $sl * 1.5) && (! $short || $short <= min($roomShort - 36, $ss * 1.5 + 6)) => ['tight', 2, "{$size} is bigger than {$spot} but fits ".PlanRooms::the($roomName).' if the layout shifts.'],
            default => ['too_big', 3, "{$size} won't fit {$spot}; ".PlanRooms::the($roomName).' is '.Dim::feet($roomLong, $roomShort).'.'],
        };

        if ($status !== 'too_big' && $roomLong) {
            $note .= ' '.self::share($long, $short, $roomLong, $roomShort);
        }

        return compact('status', 'rank', 'note', 'room', 'roomName') + ['slotName' => $name];
    }

    /** Fractions Rich can picture: "about 2/3 of the 11'6" wall, about 1/4 of the floor, 5' clear in front." */
    public static function share(int $long, ?int $short, int $roomLong, int $roomShort): string
    {
        // Big pieces go along the long wall, as in the design book's layouts.
        $wall = $roomLong;
        $parts = [];
        $w = self::fraction($long / $wall);
        $parts[0] = ($w === 'under 1/10' ? $w : "about {$w}").' of the '.self::feet($wall).' wall';
        if ($short) {
            $f = self::fraction(($long * $short) / ($roomLong * $roomShort));
            $parts[] = ($f === 'under 1/10' ? $f : "about {$f}").' of the floor';
            $clear = $roomShort - $short;
            if ($clear >= 24) {
                $parts[] = self::feet($clear).' clear in front of it'.($clear >= 36 ? ', plenty of room to walk up to it' : ', a snug walkway');
            }
        }

        return 'It takes '.implode(', ', $parts).'.';
    }

    public static function fraction(float $x): string
    {
        $options = ['1/8' => .125, '1/6' => 1 / 6, '1/5' => .2, '1/4' => .25, '1/3' => 1 / 3, '2/5' => .4, '1/2' => .5,
            '3/5' => .6, '2/3' => 2 / 3, '3/4' => .75, '4/5' => .8, 'nearly all' => .92, 'all' => 1.0];
        if ($x < .1) {
            return 'under 1/10';
        }

        return collect($options)->sortBy(fn ($v) => abs($v - $x))->keys()->first();
    }

    public static function feet(int $in): string
    {
        return Dim::feetOnly($in);
    }

    /** Warnings about the doors and stairs between the front door and the room. */
    private function path(array $room, array $size, string $text): array
    {
        if (preg_match(self::KNOCKDOWN, mb_strtolower($text))) {
            return [];
        }
        $dims = $size['all'];
        if (count($dims) < 2) {
            return [];
        }
        $thin = min($dims);
        $floor = $room['floor'] ?? 'main';
        $doors = [['front door', self::FRONT_DOOR]];
        if (str_starts_with($floor, 'upper')) {
            $roomDoor = collect($room['openings'] ?? [])->where('type', 'door')->where('label', 'door')
                ->map(fn ($o) => $o['to'] - $o['from'])->min();
            $doors[] = ['bedroom door', $roomDoor ?: 30];
        } elseif ($floor === 'lower') {
            $doors[] = ['basement door (about 30", a guess)', self::BASEMENT_DOOR];
        } elseif (str_starts_with($floor, 'main (rear')) {
            return [];
        }

        $warn = [];
        foreach ($doors as [$name, $w]) {
            // Height unknown: only flag when both footprint sides are wider than the door.
            if ($thin > $w - 1) {
                $warn[] = "Check it fits through the {$name}: ".Dim::ft($w).' wide, its smallest side is '.Dim::ft($thin).'.';
                break;
            }
        }
        if ($floor !== 'main' && max($dims) > 78 && $thin > 28) {
            $warn[] = 'Long and bulky: measure the stair turn before buying.';
        }

        return $warn;
    }

    private function result(string $status, string $label, array $notes, ?string $slot = null, ?string $room = null): array
    {
        return compact('status', 'label', 'notes', 'slot', 'room');
    }

    /** @return array<int, array{room:array, slot:array}> planned spots with sizes */
    public static function slotsFor(string $slug): array
    {
        $out = [];
        foreach (DesignImporter::design()['rooms'] ?? [] as $room) {
            foreach ($room['items'] ?? [] as $i) {
                if (($i['wishlist_id'] ?? null) === $slug && ! empty($i['w']) && ! empty($i['d'])) {
                    $out[] = ['room' => $room, 'slot' => $i];
                }
            }
        }

        return $out;
    }
}
