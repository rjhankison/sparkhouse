<?php

namespace App\Models;

use App\Support\PlanRooms;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/** A private link to one room for friends and family: no login, turned off any time. */
class ShareLink extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['show_budget' => 'boolean', 'active' => 'boolean', 'last_used_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $l) => $l->token ??= Str::random(24));
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function finds(): HasMany
    {
        return $this->hasMany(Find::class);
    }

    /** The address to send, on the phone-reachable domain. */
    public function url(): string
    {
        return rtrim(config('sparkhouse.public_url'), '/').'/share/'.$this->token;
    }

    public function isHouse(): bool
    {
        return $this->room_id === null;
    }

    /** Rooms this link opens, in floor-plan order: one room, or every room with pieces on the plan. */
    public function rooms(): Collection
    {
        if (! $this->isHouse()) {
            return collect([$this->room])->filter();
        }
        $order = array_flip(PlanRooms::names());

        return Room::whereHas('pieces')->get()->sortBy(fn (Room $r) => $order[$r->name] ?? 99)->values();
    }

    public static function slug(Room $room): string
    {
        return Str::slug(str_replace('#', '', $room->name));
    }

    /** Path of a room's shared page under this link. */
    public function roomPath(Room $room): string
    {
        return '/share/'.$this->token.($this->isHouse() ? '/'.self::slug($room) : '');
    }
}
