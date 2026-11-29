<?php

namespace App\Filament\Pages;

use App\Filament\Actions\AddByLinkAction;
use App\Filament\Resources\Rooms\RoomResource;
use App\Models\Listing;
use App\Models\ListingFeedback;
use App\Models\Room;
use App\Models\WishlistItem;
use App\Services\Chat\ClaudeChat;
use App\Services\Chat\ListingAdvisor;
use App\Services\Examples;
use App\Services\PreferenceLearner;
use App\Services\Rescorer;
use App\Services\SellerMessage;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Storage;

/** One match at a time: swipe right to keep, left to pass and say why. */
class Swipe extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedHandThumbUp;

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Swipe matches';

    protected static ?string $title = 'Swipe matches';

    protected static ?string $slug = 'swipe';

    protected string $view = 'filament.pages.swipe';

    /** Only show matches for one wishlist item. */
    public ?int $itemId = null;

    /** Listing waiting for decline feedback. */
    public ?int $askFor = null;

    public array $reasons = [];

    public string $note = '';

    /** Last decision, for undo. */
    public ?int $lastId = null;

    public string $lastStatus = 'new';

    public string $question = '';

    public ?string $chatNotice = null;

    /** swipe | later */
    public string $tab = 'swipe';

    /** A match to show first (from a link in an email: /swipe?m=123). Cleared once it's decided. */
    #[\Livewire\Attributes\Url(as: 'm')]
    public ?int $show = null;

    /** Kept listing whose "contact the seller" sheet is open (right after a right swipe). */
    public ?int $contactFor = null;

    /** "Contact seller" from an email: /swipe?contact=123 keeps it and opens the seller sheet. */
    #[\Livewire\Attributes\Url(as: 'contact')]
    public ?int $contactLink = null;

    public function mount(): void
    {
        if ($this->contactLink) {
            $l = Listing::find($this->contactLink); // only their own, through the shopper scope
            if ($l && $l->status === 'new' && ! $l->decided_at) {
                $this->keep($l->id); // asking the seller is a right swipe
            } elseif ($l) {
                $this->contactFor = $l->id;
            }
            $this->contactLink = null;
        }
    }

    public static function getNavigationBadge(): ?string
    {
        $n = self::queue()->count();

        return $n ? (string) $n : null;
    }

    protected function getHeaderActions(): array
    {
        return [AddByLinkAction::make()];
    }

    public static function queue(?int $itemId = null): Builder
    {
        return Listing::query()->with('wishlistItem')
            ->where('status', 'new')
            // Items he stopped searching for drop out of the queue.
            ->whereHas('wishlistItem', fn (Builder $w) => $w->where('active', true))
            ->whereNull('decided_at')
            // Ones Rich added by link always show, first.
            ->where(fn (Builder $q) => $q->where('score', '>=', config('sparkhouse.alert_score') - 2)->orWhere('source', '!=', 'craigslist'))
            ->when($itemId, fn (Builder $query) => $query->where('wishlist_item_id', $itemId))
            ->orderByRaw("source = 'craigslist'")->orderByDesc('score')->orderByDesc('first_seen_at');
    }

    public function keep(int $id): void
    {
        $l = Listing::findOrFail($id);
        $this->lastStatus = $l->status;
        $l->update(['status' => 'interested', 'decided_at' => now()]);
        app(PreferenceLearner::class)->record($l, 'keep');
        $this->lastId = $id;
        $this->contactFor = $id;
    }

    /** The seller's number or email, pasted from Craigslist's Reply panel. */
    public function saveSellerContact(int $id, string $pasted): void
    {
        $l = Listing::find($id); // their own only
        $contact = SellerMessage::parseContact($pasted);
        if (! $l || ! $contact) {
            Notification::make()->title('That doesn\'t look like a phone number or email')->warning()->send();

            return;
        }
        $l->update($contact);
    }

    public function forgetSellerContact(int $id, string $which): void
    {
        if (in_array($which, ['seller_phone', 'seller_email'], true)) {
            Listing::find($id)?->update([$which => null]);
        }
    }

    public function closeContact(): void
    {
        $this->contactFor = null;
    }

    /** "I messaged them": note it and move on to the next match. */
    public function contacted(int $id): void
    {
        Listing::whereKey($id)->update(['contacted_at' => now()]);
        $this->contactFor = null;
        Notification::make()->title('Noted. Find it under Matches, Interested.')->success()->send();
    }

    /** Maybe: park it until the seller answers (photos, size, weight limit). */
    public function later(int $id): void
    {
        $l = Listing::findOrFail($id);
        $this->lastStatus = $l->status;
        $l->update(['status' => 'later', 'decided_at' => now()]);
        $l->feedback()->create(['verdict' => 'later']);
        $this->lastId = $id;
    }

    public function markAsked(int $id): void
    {
        Listing::whereKey($id)->update(['contacted_at' => now()]);
        Notification::make()->title('Marked as asked')->success()->send();
    }

    /** Pin this match as the look to find for its wishlist item; matches get re-scored against it. */
    public function useAsExample(int $id): void
    {
        $l = Listing::with('wishlistItem')->findOrFail($id);
        app(Examples::class)->fromListing($l);
        app(Rescorer::class)->run();
        Notification::make()->title('Saved as an example')->body('Matches that look like it now rank higher for '.$l->wishlistItem->name.'.')->success()->send();
    }

    public function ask(int $id): void
    {
        if (! \App\Models\User::viewerIsOwner()) {
            return;
        }
        $r = app(ListingAdvisor::class)->ask(Listing::findOrFail($id), $this->question);
        $this->chatNotice = $r['ok'] ? null : $r['text'];
        if ($r['ok']) {
            $this->question = '';
        }
    }

    public function showTab(string $tab): void
    {
        $this->tab = in_array($tab, ['swipe', 'later'], true) ? $tab : 'swipe';
    }

    public function decline(int $id): void
    {
        $l = Listing::findOrFail($id);
        $this->lastStatus = $l->status;
        $l->update(['status' => 'dismissed', 'decided_at' => now()]);
        $this->lastId = $id;
        $this->askFor = $id;
        $this->reasons = [];
        $this->note = '';
    }

    public function toggleReason(string $key): void
    {
        if (! isset(ListingFeedback::REASONS[$key])) {
            return;
        }
        $this->reasons = in_array($key, $this->reasons, true)
            ? array_values(array_diff($this->reasons, [$key]))
            : [...$this->reasons, $key];
    }

    public function saveFeedback(): void
    {
        if ($l = Listing::find($this->askFor)) {
            app(PreferenceLearner::class)->record($l, 'decline', $this->reasons, trim($this->note));
            if ($this->reasons || trim($this->note) !== '') {
                Notification::make()->title('Thanks, noted')->body('Future matches will take this into account.')->send();
            }
        }
        $this->askFor = null;
        $this->reasons = [];
        $this->note = '';
    }

    public function undo(): void
    {
        $l = Listing::find($this->lastId);
        if (! $l) {
            return;
        }
        $l->feedback()->latest('id')->first()?->delete();
        $l->update(['status' => $this->lastStatus, 'decided_at' => $this->lastStatus === 'new' ? null : now()]);
        app(PreferenceLearner::class)->rebuild($l->wishlistItem?->user_id);
        $this->lastId = null;
        $this->askFor = null;
        $this->contactFor = null;
    }

    protected function getViewData(): array
    {
        $q = self::queue($this->itemId);
        $linked = $this->show ? (clone $q)->whereKey($this->show)->first() : null;
        if ($this->show && ! $linked) {
            $this->show = null; // already decided, or not theirs
        }
        $current = $this->askFor ? Listing::with('wishlistItem')->find($this->askFor) : ($linked ?? $q->first());
        $contact = $this->contactFor ? Listing::with('wishlistItem')->find($this->contactFor) : null;

        $messages = app(SellerMessage::class);
        $later = Listing::with('wishlistItem')->where('status', 'later')
            ->orderByRaw('contacted_at is not null')->orderByDesc('score')->get();

        return [
            'card' => $current,
            'contact' => $contact,
            'tel' => fn (Listing $l) => $messages->telUrl($l),
            'site' => fn (Listing $l) => $messages->site($l),
            'later' => $later,
            'message' => fn (Listing $l) => $messages->for($l),
            'sms' => fn (Listing $l) => $messages->smsUrl($l),
            'mailto' => fn (Listing $l) => $messages->mailUrl($l),
            'phone' => fn (Listing $l) => $messages->phone($l),
            'subject' => fn (Listing $l) => $messages->subject($l),
            'left' => $q->count(),
            'items' => WishlistItem::where('active', true)->whereHas('listings', fn (Builder $query) => $query->where('status', 'new')->whereNull('decided_at')
                // Ones Rich added by link always show, first.
                ->where(fn (Builder $q) => $q->where('score', '>=', config('sparkhouse.alert_score') - 2)->orWhere('source', '!=', 'craigslist')))->orderBy('priority')->get()->mapWithKeys(fn (WishlistItem $w) => [$w->id => $w->label()]),
            'reasonOptions' => ListingFeedback::REASONS,
            'chatReady' => ClaudeChat::configured(),
            // Ask Claude is billed to Rich's key: his alone for now.
            'chatAllowed' => \App\Models\User::viewerIsOwner(),
            'rooms' => Room::all()->mapWithKeys(fn ($r) => [$r->name => [
                'img' => ($img = collect($r->style_images ?? [])->first(fn ($p) => str_ends_with($p, '.png')))
                    ? Storage::disk('public')->url($img)
                    : (($p = collect($r->photos ?? [])->first()) ? Storage::disk('public')->url(is_array($p) ? ($p['path'] ?? '') : $p) : null),
                'url' => RoomResource::getUrl('view', ['record' => $r]),
            ]])->filter(fn ($r) => $r['img'])->all(),
        ];
    }
}
