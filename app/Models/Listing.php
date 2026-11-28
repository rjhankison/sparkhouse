<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Listing extends Model
{
    protected $guarded = [];

    public const STATUSES = [
        'new' => 'New',
        'interested' => 'Interested',
        'later' => 'Later (need info)',
        'dismissed' => 'Dismissed',
        'bought' => 'Bought',
        'rejected' => 'Filtered out',
    ];

    protected function casts(): array
    {
        return [
            'reasons' => 'array',
            'fit' => 'array',
            'images' => 'array',
            'upgrades' => 'array',
            'decided_at' => 'datetime',
            'contacted_at' => 'datetime',
            'notified_at' => 'datetime',
            'first_seen_at' => 'datetime',
            'last_seen_at' => 'datetime',
        ];
    }

    public function wishlistItem(): BelongsTo
    {
        return $this->belongsTo(WishlistItem::class);
    }

    public function feedback(): HasMany
    {
        return $this->hasMany(ListingFeedback::class);
    }

    public function chats(): HasMany
    {
        return $this->hasMany(ListingChat::class)->orderBy('id');
    }

    /** @return array<string> every photo, main photo first */
    public function gallery(): array
    {
        return array_values(array_unique(array_filter([$this->image_url, ...($this->images ?? [])])));
    }

    public function priceLabel(): string
    {
        return match (true) {
            $this->price === null => '?',
            $this->price === 0 => 'Free',
            default => '$'.number_format($this->price),
        };
    }
}
