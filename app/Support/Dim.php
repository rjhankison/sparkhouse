<?php

namespace App\Support;

/**
 * Rich reads sizes in feet and inches. Same format as the design book: 30" and up as
 * 8'8" (104"), with inches kept in parentheses to match how listings state sizes; smaller sizes in inches.
 */
class Dim
{
    /** 104 => 8'8" (104"), 84 => 7' (84"), 16 => 16" */
    public static function ft(?int $in): string
    {
        if ($in === null) {
            return '?';
        }

        return $in < 30 ? $in.'"' : self::feetOnly($in)." ({$in}\")";
    }

    /** 104 => 8'8" */
    public static function feetOnly(int $in): string
    {
        if ($in < 12) {
            return $in.'"';
        }
        $f = intdiv($in, 12);
        $r = $in % 12;

        return $r ? "{$f}'{$r}\"" : "{$f}'";
    }

    /** Plan sizes without the inches: 60, 30 => 5' x 2'6" */
    public static function feet(?int ...$in): string
    {
        return implode(' x ', array_map(fn ($i) => self::feetOnly($i), array_values(array_filter($in, fn ($i) => $i !== null && $i > 0))));
    }

    /** 104, 38 => 8'8" x 3'2" (104" x 38") */
    public static function size(?int ...$in): string
    {
        $in = array_values(array_filter($in, fn ($i) => $i !== null && $i > 0));
        if (! $in) {
            return '';
        }
        if (max($in) < 30) {
            return implode(' x ', array_map(fn ($i) => $i.'"', $in));
        }

        return implode(' x ', array_map(fn ($i) => self::feetOnly($i), $in)).' ('.implode(' x ', array_map(fn ($i) => $i.'"', $in)).')';
    }

    /** Rewrites "100-108 in" or "60\"" in free text as 8'4"-9' (100-108") and 5' (60"). Leaves sizes under 30" alone, and text already in feet (the "108\"" in "(100-108\")"). */
    public static function rewrite(string $text): string
    {
        return preg_replace_callback('/(?<![\'\d(\-])(\d{2,3})(?:\s*(-|to)\s*(\d{2,3}))?\s*(?:in\b\.?|inches\b|")/', function ($m) {
            $a = (int) $m[1];
            $b = isset($m[3]) && $m[3] !== '' ? (int) $m[3] : null;
            if (max($a, $b ?? 0) < 30) {
                return $m[0];
            }

            return $b === null ? self::ft($a) : self::feetOnly($a).'-'.self::feetOnly($b)." ({$a}-{$b}\")";
        }, $text);
    }
}
