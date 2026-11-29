<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Rich (the owner) has the whole app: house, rooms, design, sharing. Friends he invites get their
 * own search: a wishlist, matches scored for their area and style, and Swipe.
 */
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $guarded = ['id', 'is_owner'];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_owner' => 'boolean',
            'tall' => 'boolean',
            'style' => 'array',
            'onboarded_at' => 'datetime',
            'first_search_at' => 'datetime',
            'welcome_due_at' => 'datetime',
            'welcome_sent_at' => 'datetime',
            'digest_sent_at' => 'datetime',
        ];
    }

    /** Rich always; a friend while the invite they signed up with is still on. */
    public function canAccessPanel(Panel $panel): bool
    {
        return $this->isOwner() || ! $this->invite_id || (bool) Invite::whereKey($this->invite_id)->value('active');
    }

    public function isOwner(): bool
    {
        return (bool) $this->is_owner;
    }

    /** The person signed in on a web request, for scoping what they see. Null in commands and jobs. */
    public static function viewer(): ?self
    {
        $u = auth()->hasUser() ? auth()->user() : null;

        return $u instanceof self ? $u : null;
    }

    /** True for Rich, and when nobody is signed in (commands, scheduler). */
    public static function viewerIsOwner(): bool
    {
        return self::viewer()?->isOwner() ?? true;
    }

    public function wishlistItems(): HasMany
    {
        return $this->hasMany(WishlistItem::class);
    }

    public function needsOnboarding(): bool
    {
        return ! $this->isOwner() && $this->onboarded_at === null;
    }

    /** Craigslist search area: site, zip and radius. */
    public function searchArea(): array
    {
        return [
            'site' => $this->craigslist_site ?: config('sparkhouse.craigslist.site'),
            'postal' => $this->postal ?: config('sparkhouse.craigslist.postal'),
            'radius_miles' => $this->radius_miles ?: config('sparkhouse.craigslist.radius_miles'),
        ];
    }
}
