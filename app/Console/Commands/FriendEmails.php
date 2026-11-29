<?php

namespace App\Console\Commands;

use App\Mail\FriendMatches;
use App\Models\Listing;
use App\Models\User;
use App\Services\ListingPoller;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Friends' searches and emails. Every minute: run the first search for anyone who just finished setup,
 * and send the "your matches are ready" email once it's due (about 30 minutes after setup).
 * With --digest (evenings): email each friend their new strong matches since the last email.
 */
class FriendEmails extends Command
{
    protected $signature = 'sparkhouse:friends {--digest : Send the daily roundup of new matches}';

    protected $description = 'First searches and match emails for friends using Sparkhouse';

    public function handle(ListingPoller $poller): int
    {
        $friends = User::where('is_owner', false)->whereNotNull('onboarded_at')->get()->filter(fn (User $u) => $u->canAccessPanel(filament()->getPanel('admin')));

        if ($this->option('digest')) {
            foreach ($friends->whereNotNull('welcome_sent_at') as $u) {
                $this->send($u, $this->matches($u, (int) config('sparkhouse.alert_score'), onlyNew: true), welcome: false);
            }

            return self::SUCCESS;
        }

        foreach ($friends->whereNull('first_search_at') as $u) {
            $u->forceFill(['first_search_at' => now()])->save();
            $this->line("First search for {$u->email}");
            try {
                $poller->run(log: fn ($l) => $this->line('  '.$l), onlyUserId: $u->id);
            } catch (Throwable $e) {
                Log::warning('first search for a friend failed', ['user' => $u->id, 'error' => $e->getMessage()]);
            }
        }
        foreach ($friends as $u) {
            if ($u->welcome_sent_at === null && $u->first_search_at !== null && $u->welcome_due_at?->isPast()) {
                $this->send($u, $this->matches($u, (int) config('sparkhouse.alert_score') - 2), welcome: true);
            }
        }

        return self::SUCCESS;
    }

    /** Their best undecided matches, best first. */
    private function matches(User $u, int $min, bool $onlyNew = false)
    {
        return Listing::withoutGlobalScopes()->with('wishlistItem')
            ->whereIn('wishlist_item_id', $u->wishlistItems()->where('active', true)->select('id'))
            ->where('status', 'new')->whereNull('decided_at')->where('score', '>=', $min)
            ->when($onlyNew, fn ($q) => $q->whereNull('notified_at'))
            ->orderByDesc('score')->orderByDesc('first_seen_at')->take(8)->get();
    }

    private function send(User $u, $matches, bool $welcome): void
    {
        if (! $welcome && $matches->isEmpty()) {
            return;
        }
        try {
            Mail::to($u->email)->send(new FriendMatches($u, $matches, $welcome));
        } catch (Throwable $e) {
            Log::warning('friend email failed', ['user' => $u->id, 'error' => $e->getMessage()]);
            $this->error("Email to {$u->email} failed: {$e->getMessage()}");

            return;
        }
        Listing::withoutGlobalScopes()->whereIn('id', $matches->pluck('id'))->update(['notified_at' => now()]);
        $u->forceFill($welcome ? ['welcome_sent_at' => now(), 'digest_sent_at' => now()] : ['digest_sent_at' => now()])->save();
        $this->info(($welcome ? 'Welcome' : 'Digest')." email to {$u->email}: {$matches->count()} matches");
    }
}
