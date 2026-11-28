<?php

namespace App\Services;

use App\Models\Listing;
use Illuminate\Support\Str;

/**
 * A ready-to-send note to a seller that asks for whatever the listing is missing:
 * photos, measurements, the weight limit, condition. Craigslist has no messaging API and
 * its reply flow uses relay email and captchas, so Rich copies this into the reply himself.
 */
class SellerMessage
{
    /** Extra questions per wishlist item. */
    private const ITEM_ASKS = [
        'bunk-bed' => 'does it come with all the hardware, the ladder and the guardrails?',
        'sofa' => 'is it from a smoke-free, pet-free home?',
        'dining' => 'does the table have leaves, and how many chairs come with it?',
        'cubbies' => 'are the bins or baskets included?',
        'kids-dresser' => 'do all the drawers slide smoothly?',
        'primary-dresser' => 'do all the drawers slide smoothly?',
        'gym-rack' => 'what is its rated capacity, and does it come with the safety arms?',
        'projector' => 'how many lamp hours does it have, and does it come with the remote?',
        'speakers' => 'can I hear them working when I pick them up?',
    ];

    public function for(Listing $l): string
    {
        $item = $l->wishlistItem;
        $slug = $item?->slug;
        $name = Str::of($l->title)->lower()->limit(50, '')->trim()->toString();

        $asks = [];
        if (! $l->image_url) {
            $asks[] = 'a few photos';
        } else {
            $asks[] = 'a couple more photos, including any wear';
        }
        if (in_array($l->fit['status'] ?? null, ['unknown', null], true) && ($l->fit['label'] ?? '') !== 'Size not needed') {
            $asks[] = 'the measurements (width, depth and height)';
        }
        if ($item?->min_weight_lbs && ! $l->weight_limit_lbs) {
            $asks[] = $slug === 'bunk-bed' ? 'the weight limit for the top bunk (I want to be able to climb up too)' : 'the weight limit';
        }

        if (($l->fit['tall']['status'] ?? null) === 'unknown') {
            $asks[] = match ($slug) {
                'sofa' => "the seat depth and back height (I'm 6'5\")",
                'stools' => 'the seat height',
                'office' => "whether the seat and back adjust (I'm 6'5\")",
                'bunk-bed' => 'the overall height',
                default => null,
            };
            $asks = array_values(array_filter($asks));
        }

        $lines = ["Hi! Is your {$name} still available?"];
        if ($asks) {
            $lines[] = 'If so, could you send me '.self::join($asks).'?';
        }
        if ($slug && isset(self::ITEM_ASKS[$slug])) {
            $lines[] = 'Also, '.self::ITEM_ASKS[$slug];
        }
        $lines[] = "I'm in Fitchburg and can pick it up in the next few days. Thanks!";

        return implode(' ', $lines);
    }

    /** A phone number in the listing, if the seller put one in the description. */
    public function phone(Listing $l): ?string
    {
        if (preg_match('/(?<!\d)\(?([2-9]\d{2})\)?[\s.-]?(\d{3})[\s.-]?(\d{4})(?!\d)/', (string) $l->body, $m)) {
            return "+1{$m[1]}{$m[2]}{$m[3]}";
        }

        return null;
    }

    public function smsUrl(Listing $l): ?string
    {
        $phone = $this->phone($l);

        return $phone ? "sms:{$phone}&body=".rawurlencode($this->for($l)) : null;
    }

    private static function join(array $parts): string
    {
        return count($parts) < 2 ? ($parts[0] ?? '') : implode(', ', array_slice($parts, 0, -1)).' and '.end($parts);
    }
}
