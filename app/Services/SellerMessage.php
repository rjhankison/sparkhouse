<?php

namespace App\Services;

use App\Models\Listing;
use Illuminate\Support\Str;

/**
 * A ready-to-send note to a seller that asks for whatever the listing is missing:
 * photos (only if it has none), measurements (only if none are written), the weight limit, condition. Craigslist has no messaging API and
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
        $own = $item?->isOwners() ?? true;
        // Friends' items use their template kind (sofa, dining...) for the extra questions.
        $slug = $own ? $item?->slug : $item?->kind;
        $tall = $own ? "I'm 6'5\"" : "I'm tall";
        // Short enough to read naturally, cut at a whole word: "l-shaped sectional sofa with hide-a-bed".
        $name = Str::of($l->title)->lower()->limit(45, '', preserveWords: true)->trim()->toString();
        do {
            $before = $name;
            $name = preg_replace('/\s+(and|with|w\/|in|for|of|or|the|a|plus)$/u', '', rtrim($name, " -,.;:/&+("));
        } while ($name !== $before);

        $asks = [];
        // Only ask for what the listing is missing: photos when it has none, sizes when none are written.
        if (! $l->gallery()) {
            $asks[] = 'a few photos';
        }
        $dims = $l->dimensions ? ListingScorer::dimensions($l->dimensions) : ListingScorer::dimensions($l->title.' '.$l->body.' '.Listing::detailsText($l->details));
        if (! $dims && in_array($l->fit['status'] ?? null, ['unknown', null], true) && ($l->fit['label'] ?? '') !== 'Size not needed') {
            $asks[] = 'the measurements (width, depth and height)';
        }
        if ($item?->min_weight_lbs && ! $l->weight_limit_lbs) {
            $asks[] = $slug === 'bunk-bed' ? 'the weight limit for the top bunk (I want to be able to climb up too)' : 'the weight limit';
        }

        if (($l->fit['tall']['status'] ?? null) === 'unknown') {
            $asks[] = match ($slug) {
                'sofa' => "the seat depth and back height ({$tall})",
                'stools' => 'the seat height',
                'office' => "whether the seat and back adjust ({$tall})",
                'bunk-bed' => count($dims) >= 3 ? null : 'the overall height',
                default => null,
            };
            $asks = array_values(array_filter($asks));
        }

        $lines = ["Hi! Is your {$name} still available?"];
        if ($asks) {
            $lines[] = 'If so, could you send me '.self::join($asks).'?';
        }
        if ($slug && isset(self::ITEM_ASKS[$slug])) {
            $lines[] = $asks ? 'Also, '.self::ITEM_ASKS[$slug] : ucfirst(self::ITEM_ASKS[$slug]);
        }
        $lines[] = ($own ? "I'm in Fitchburg and can" : "I'm local and can").' pick it up this week. Thanks!';

        return implode(' ', $lines);
    }

    /** The seller's number: pasted from Craigslist's Reply panel, else one in the description. */
    public function phone(Listing $l): ?string
    {
        if ($l->seller_phone) {
            return $l->seller_phone;
        }
        if (preg_match('/(?<!\d)\(?([2-9]\d{2})\)?[\s.-]?(\d{3})[\s.-]?(\d{4})(?!\d)/', $l->title.' '.$l->body, $m)) {
            return "+1{$m[1]}{$m[2]}{$m[3]}";
        }

        return null;
    }

    public function smsUrl(Listing $l): ?string
    {
        $phone = $this->phone($l);

        return $phone ? "sms:{$phone}&body=".rawurlencode($this->for($l)) : null;
    }

    public function subject(Listing $l): string
    {
        return Str::limit($l->title, 70).($this->site($l) ? ' ('.$this->site($l).')' : '');
    }

    /** mailto: with the seller's pasted relay address, subject and the message filled in. */
    public function mailUrl(Listing $l): ?string
    {
        return $l->seller_email
            ? 'mailto:'.$l->seller_email.'?subject='.rawurlencode($this->subject($l)).'&body='.rawurlencode($this->for($l))
            : null;
    }

    /**
     * Whatever was pasted from the Reply panel, as ['seller_phone' => '+16085551234'] or ['seller_email' => '...'].
     * Null if it's neither.
     */
    public static function parseContact(string $pasted): ?array
    {
        $v = trim($pasted);
        if (preg_match('/[A-Z0-9._%+-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', $v, $m)) {
            return ['seller_email' => mb_strtolower($m[0])];
        }
        $digits = preg_replace('/\D/', '', $v);
        if (strlen($digits) === 11 && $digits[0] === '1') {
            $digits = substr($digits, 1);
        }
        if (strlen($digits) === 10 && $digits[0] >= '2') {
            return ['seller_phone' => '+1'.$digits];
        }

        return null;
    }

    /** "+16085551234" as "(608) 555-1234". */
    public static function prettyPhone(?string $p): ?string
    {
        return $p && preg_match('/^\+1(\d{3})(\d{3})(\d{4})$/', $p, $m) ? "({$m[1]}) {$m[2]}-{$m[3]}" : $p;
    }

    public function telUrl(Listing $l): ?string
    {
        $phone = $this->phone($l);

        return $phone ? "tel:{$phone}" : null;
    }

    /** Where the listing lives, for the "reply there" button: Craigslist, Facebook Marketplace, OfferUp... */
    public function site(Listing $l): ?string
    {
        $host = (string) parse_url((string) $l->url, PHP_URL_HOST);

        return match (true) {
            str_contains($host, 'craigslist.org') => 'Craigslist',
            str_contains($host, 'facebook.com') => 'Marketplace',
            str_contains($host, 'offerup.com') => 'OfferUp',
            str_contains($host, 'nextdoor.com') => 'Nextdoor',
            str_contains($host, 'estatesales') => 'EstateSales',
            $host !== '' && $l->source !== 'friend' => Str::of($host)->after('www.')->before('.')->headline()->toString(),
            default => null,
        };
    }

    private static function join(array $parts): string
    {
        return count($parts) < 2 ? ($parts[0] ?? '') : implode(', ', array_slice($parts, 0, -1)).' and '.end($parts);
    }
}
