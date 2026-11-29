<?php

namespace App\Services;

use App\Models\WishlistItem;
use App\Support\Dim;

/**
 * Rich is 6'5". Seats, desks and the top bunk need to work for a tall body:
 * long, deep sofas; tall-backed, adjustable chairs; desks at 30" or adjustable;
 * stools at counter height (24-26") for the 36" island; headroom over the top bunk.
 *
 * @phpstan-type Tall array{status:string, note:?string}
 */
class TallFit
{
    public const HEIGHT_IN = 77;

    /** Upstairs ceiling is assumed 8' (the plan doesn't say). */
    public const UPSTAIRS_CEILING_IN = 96;

    /** @return array{status:string, note:?string} status: good | warn | unknown | n/a */
    public function check(string $text, WishlistItem $item): array
    {
        $t = mb_strtolower($text);
        $has = fn (string $re) => (bool) preg_match('/\b(?:'.$re.')\b/', $t);
        $size = RoomFit::measure($text);

        $r = match ($item->isOwners() ? $item->slug : $item->kind) {
            'sofa' => $this->sofa($has, $size),
            'stools' => $this->stools($t, $has),
            'office' => $this->office($t, $has, $size),
            'kids-desk', 'dining' => $has('big and tall|extra tall|oversized chairs?') ? $this->r('good', 'Roomy seating for a tall frame.') : $this->r('n/a'),
            'bunk-bed' => $this->bunk($size),
            default => $this->r('n/a'),
        };
        if (! $item->isOwners() && $r['note']) {
            $r['note'] = str_replace(["at 6'5\"", "for 6'5\"", "6'5\""], ['for a tall person', 'for a tall person', 'a tall person'], $r['note']);
        }

        return $r;
    }

    private function sofa(callable $has, array $size): array
    {
        if ($has('loveseat|love seat|settee|apartment size|apartment sofa|small sofa|compact|petite|low[- ]profile|low[- ]back|low[- ]slung')) {
            return $this->r('warn', 'Sounds small or low for 6\'5": look for a deep seat, high back and 84"+ length.');
        }
        $long = $size['w'];
        $deep = $size['d'];
        if ($long && $long < 78) {
            return $this->r('warn', Dim::ft($long)." long: too short to stretch out at 6'5\". Aim for 7' (84\") or longer.");
        }
        if ($deep && $deep < 34) {
            return $this->r('warn', Dim::ft($deep)." deep: likely a shallow seat. 3'2\" (38\") or deeper fits long legs.");
        }
        $good = $has('deep seat(?:ed|s)?|extra deep|oversized|extra long|chaise|sectional|high back|tall back|pillow back|sleeper');
        if (($long && $long >= 84) || ($deep && $deep >= 38) || $good) {
            $bits = array_filter([
                $long && $long >= 84 ? Dim::ft($long).' long' : null,
                $deep && $deep >= 38 ? Dim::ft($deep).' deep' : null,
                $good ? 'deep or oversized seating' : null,
            ]);

            return $this->r('good', 'Good for a tall frame: '.implode(', ', $bits).'.');
        }

        return $this->r('unknown', 'Ask for seat depth (22"+) and back height.');
    }

    private function stools(string $t, callable $has): array
    {
        if ($has('bar height|bar stools?') && ! $has('counter')) {
            return $this->r('warn', 'Bar height (about 30") is too tall for the 36" island; you want counter height, 24-26".');
        }
        if (preg_match('/\b(2[4-6])\s*(?:"|in|inch)/', $t) || $has('counter height|counter stools?')) {
            $foot = $has('footrest|foot rest|foot ring') ? ' Has a footrest, which helps long legs.' : ' Check the footrest sits low enough for long legs.';

            return $this->r('good', 'Counter height fits the island.'.$foot);
        }
        if (preg_match('/\b(1[6-9])\s*(?:"|in|inch)/', $t)) {
            return $this->r('warn', 'That seat height sounds like a dining chair, too low for the island.');
        }

        return $this->r('unknown', 'Ask for the seat height: 24-26" for the island.');
    }

    private function office(string $t, callable $has, array $size): array
    {
        if ($has('big and tall|big & tall|high back|headrest|herman miller|aeron|steelcase|leap|gesture')) {
            return $this->r('good', 'Tall-friendly chair: high back and adjustable.');
        }
        if ($has('standing desk|sit[- ]stand|adjustable height|height adjustable|electric desk')) {
            return $this->r('good', 'Adjustable height suits a 6\'5" frame.');
        }
        if ($has('mid[- ]back|low[- ]back|task chair|kids|student desk|small desk|compact desk')) {
            return $this->r('warn', 'Likely small for 6\'5". Look for a high back and adjustable height.');
        }
        if ($size['h'] && $size['h'] >= 18 && $size['h'] < 29) {
            return $this->r('warn', Dim::ft($size['h'])." tall desk is low for 6'5\". About 2'6\" (30\") or adjustable works better.");
        }

        return $this->r('unknown', 'Check for a high back and adjustable seat, or a 30" or adjustable desk.');
    }

    private function bunk(array $size): array
    {
        $h = $size['h'];
        if (! $h || $h < 50 || $h > 90) {
            return $this->r('unknown', 'Ask for the overall height: with an 8\' ceiling, under about 68" leaves room to sit up on top.');
        }
        // Top mattress surface sits about 6" below the top rail.
        $headroom = self::UPSTAIRS_CEILING_IN - ($h - 6);

        return $headroom >= 32
            ? $this->r('good', 'About '.Dim::ft($headroom)." of headroom on the top bunk under an 8' ceiling.")
            : $this->r('warn', 'Only about '.Dim::ft($headroom)." of headroom on top under an 8' ceiling. Tight for climbing up at 6'5\".");
    }

    private function r(string $status, ?string $note = null): array
    {
        return ['status' => $status, 'note' => $note];
    }
}
