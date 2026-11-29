<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** A one-time sign-up link Rich sends a friend: /join/{token}. */
class Invite extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['used_at' => 'datetime', 'active' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::creating(fn (self $i) => $i->token ??= Str::random(32));
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function usable(): bool
    {
        return $this->active && $this->used_at === null;
    }

    public function url(): string
    {
        return rtrim(config('sparkhouse.public_url'), '/').'/join/'.$this->token;
    }
}
