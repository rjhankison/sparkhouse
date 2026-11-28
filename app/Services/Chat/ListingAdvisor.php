<?php

namespace App\Services\Chat;

use App\Models\Listing;
use App\Models\ListingChat;
use App\Services\DesignImporter;
use App\Services\PreferenceLearner;
use App\Support\Dim;
use App\Support\PlanRooms;
use Throwable;

/**
 * "Ask Claude" on a swipe card: answers questions about one listing using everything the
 * app knows (the posting, its photos, size and tall-fit checks, the room plans, the style).
 */
class ListingAdvisor
{
    public function __construct(private ClaudeChat $claude) {}

    public static function usedToday(): int
    {
        return ListingChat::where('role', 'user')->where('created_at', '>=', now(config('sparkhouse.timezone'))->startOfDay()->utc())->count();
    }

    /** @return array{ok:bool, text:string} */
    public function ask(Listing $listing, string $question): array
    {
        $question = trim(mb_substr($question, 0, 1000));
        if ($question === '') {
            return ['ok' => false, 'text' => 'Type a question first.'];
        }
        if (! ClaudeChat::configured()) {
            return ['ok' => false, 'text' => 'Add ANTHROPIC_API_KEY to .env on your Mac to turn on Ask Claude.'];
        }
        if (self::usedToday() >= config('sparkhouse.chat.daily_limit')) {
            return ['ok' => false, 'text' => "That's today's limit of ".config('sparkhouse.chat.daily_limit').' questions. It resets at midnight.'];
        }

        $history = $listing->chats()->get();
        $messages = [['role' => 'user', 'content' => $this->listingContext($listing)]];
        foreach ($history as $c) {
            $messages[] = ['role' => $c->role, 'content' => $c->content];
        }
        $messages[] = ['role' => 'user', 'content' => $question];

        try {
            $r = $this->claude->reply($this->system(), self::mergeTurns($messages));
        } catch (Throwable $e) {
            report($e);

            return ['ok' => false, 'text' => "Couldn't reach Claude just now. Try again in a minute."];
        }

        $listing->chats()->create(['role' => 'user', 'content' => $question]);
        $listing->chats()->create(['role' => 'assistant', 'content' => $r['text'],
            'input_tokens' => $r['input_tokens'], 'output_tokens' => $r['output_tokens']]);

        return ['ok' => true, 'text' => $r['text']];
    }

    /** The listing context is its own user turn; merge it with the first question so roles alternate. */
    private static function mergeTurns(array $messages): array
    {
        $out = [];
        foreach ($messages as $m) {
            $last = array_key_last($out);
            if ($last !== null && $out[$last]['role'] === $m['role']) {
                $a = is_array($out[$last]['content']) ? $out[$last]['content'] : [['type' => 'text', 'text' => $out[$last]['content']]];
                $b = is_array($m['content']) ? $m['content'] : [['type' => 'text', 'text' => $m['content']]];
                $out[$last]['content'] = array_merge($a, $b);
            } else {
                $out[] = $m;
            }
        }

        return $out;
    }

    /** Stable across every listing, so it caches. */
    public function system(): array
    {
        $d = DesignImporter::design() ?? [];
        $rooms = collect($d['rooms'] ?? [])->map(function ($r) {
            $doors = collect($r['openings'] ?? [])->whereIn('type', ['door', 'stairs', 'window', 'opening'])
                ->map(fn ($o) => trim(($o['label'] ?? $o['type']).(isset($o['from'], $o['to']) ? ' '.($o['to'] - $o['from']).'" wide on the '.$o['wall'].' wall' : '').(! empty($o['guess']) ? ' (guess)' : '')))
                ->implode('; ');
            $items = collect($r['items'] ?? [])->map(fn ($i) => "{$i['name']} (".Dim::size($i['w'], $i['d']).')')->implode('; ');

            $name = DesignImporter::ROOM_MAP[$r['id']] ?? PlanRooms::canonical($r['name'] ?? null) ?? $r['name'];

            return "- {$name} ({$r['floor']} floor): ".Dim::size($r['width_in'], $r['depth_in'])
                .(! empty($r['dims']) ? " ({$r['dims']})" : '').'. Openings: '.($doors ?: 'n/a').'. Planned pieces: '.($items ?: 'none').'.';
        })->implode("\n");

        $planRooms = collect(PlanRooms::ROOMS)->map(fn ($r, $n) => "{$n}".($r['size'] ? " ({$r['size']})" : ''))->implode(', ');
        $style = $d['style'] ?? [];
        $text = <<<TXT
        You help Rich furnish a rental at 2741 Spark St, Fitchburg WI (a Veridian "Gramercy": 3 bed, 2.5 bath, two stories plus an unfinished basement). He's thrifting because the lease is 12 months. Answer his questions about one Craigslist listing at a time, on his phone, in a swipe app.

        About Rich and the house:
        - Rich is 6'5" (77"). Kids are 5 and 8 and share Bedroom #2 in a bunk he wants to be able to climb onto himself, so the top bunk must hold an adult.
        - Moving in Dec 17; he can bring things in from Dec 2. Already owns a bed, shelving, bookshelves, weights, a bench and a drum set.
        - Upstairs ceilings are assumed 8' (96"); the plan doesn't say. Bedroom doors are 30-32", the front door 36". Bunk beds and bed frames come apart for moving.
        - Style: {$this->line($style['name'] ?? 'Warm Industrial')}. {$this->line($style['summary'] ?? '')} The house has gray LVP floors, light greige walls, espresso (near-black brown) kitchen cabinets and matte black bath fixtures. There is no navy.

        The rooms, named exactly as the builder's floor plan labels them: {$planRooms}. The plan doesn't draw the basement; it's unfinished with a framed office section.

        Layouts (width x depth), from the design book's to-scale plans:
        {$rooms}

        How to answer:
        - Lead with the answer in a sentence or two. Short paragraphs or a few bullets; this is read on a phone.
        - Name rooms only with the exact names above (for example "Bedroom #2", never "the kids' room", "BR2", "a reading nook" or "an entry zone"). Don't invent rooms or areas. To say where in a room, describe the wall or what it's next to, after the room name.
        - Write sizes of 30" and up in feet and inches with inches after, like 8'8" (104"); smaller sizes in inches (16").
        - For fit, give the actual dimensions and then fractions he can picture: "6'7" x 3'6" (79" x 42") takes about 2/3 of the 11'6" wall and about 1/4 of the floor, leaving 6' to walk up to the ladder." Name which room(s) work.
        - Use only what the listing, its photos and the app's checks say. When something isn't stated (weight limit, height, condition), say so plainly, give the typical range for that kind of piece, and suggest what to ask the seller. Never present a guess as the listing's fact.
        - Weight limits: only the manufacturer's rating counts (often a label on the frame). Say so when safety depends on it.
        - Don't recommend contacting anyone other than the seller, and don't give prices you can't support.
        TXT;

        return [['type' => 'text', 'text' => $text, 'cacheControl' => ['type' => 'ephemeral']]];
    }

    private function line(string $s): string
    {
        return trim(preg_replace('/\s+/', ' ', $s));
    }

    /** One user turn with the listing's facts and photos. */
    public function listingContext(Listing $l): array
    {
        $item = $l->wishlistItem;
        $fit = $l->fit ?? [];
        $facts = [
            'Looking for: '.($item?->name ?? '?').($item?->min_weight_lbs ? " (top bunk must hold {$item->min_weight_lbs} lb)" : '').($item?->max_price ? " (budget \${$item->max_price})" : ''),
            "Listing: {$l->title}",
            'Price: '.$l->priceLabel().' · Location: '.($l->location ?: '?').' · Link: '.$l->url,
            'Stated weight limit: '.($l->weight_limit_lbs ? "{$l->weight_limit_lbs} lb" : 'not stated'),
            'Sizes found in the listing: '.($l->dimensionsLabel() ?: 'none'),
            'App size check: '.($fit['label'] ?? 'n/a').(! empty($fit['notes']) ? ' — '.implode(' ', $fit['notes']) : ''),
            'Tall check (6\'5"): '.(($fit['tall']['status'] ?? 'n/a').(! empty($fit['tall']['note']) ? ' — '.$fit['tall']['note'] : '')),
            'Suggested room: '.($l->suggested_room ?: '?').($l->suggestion ? ' — '.$l->suggestion : ''),
            'Style match: '.($l->style_score ?? '?').'/10 · Upgradable: '.($l->upgrade_score ?? '?').'/10',
            'Why it matched: '.implode('; ', $l->reasons ?? []),
        ];
        $learned = PreferenceLearner::current();
        if (! empty($learned['dislikes']) || ! empty($learned['likes'])) {
            $facts[] = 'Learned from his swipes: likes '.(implode(', ', array_keys($learned['likes'] ?? [])) ?: '—').'; passes on '.(implode(', ', array_keys($learned['dislikes'] ?? [])) ?: '—');
        }
        $text = "Here is the listing he's looking at.\n\n".implode("\n", $facts)
            ."\n\nSeller's description:\n".(trim((string) $l->body) ?: '(none saved)');

        $content = [];
        foreach (array_slice($l->gallery(), 0, config('sparkhouse.chat.max_photos')) as $url) {
            if (str_starts_with($url, 'https://')) {
                $content[] = ['type' => 'image', 'source' => ['type' => 'url', 'url' => $url]];
            }
        }
        $content[] = ['type' => 'text', 'text' => $text];

        return $content;
    }
}
