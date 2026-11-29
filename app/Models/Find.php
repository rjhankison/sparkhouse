<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/** Something a friend or family member found for a code on the plan, waiting for Rich's review. */
class Find extends Model
{
    protected $guarded = [];

    public const STATUSES = ['pending' => 'To review', 'approved' => 'Approved', 'dismissed' => 'Dismissed'];

    protected function casts(): array
    {
        return ['photos' => 'array'];
    }

    public function shareLink(): BelongsTo
    {
        return $this->belongsTo(ShareLink::class);
    }

    public function room(): BelongsTo
    {
        return $this->belongsTo(Room::class);
    }

    public function piece(): BelongsTo
    {
        return $this->belongsTo(Piece::class);
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }

    /** Photo URLs (public disk), for the gallery. */
    public function photoUrls(bool $absolute = false): array
    {
        $disk = Storage::disk('public');
        $base = rtrim(config('sparkhouse.public_url'), '/');

        return collect($this->photos ?? [])->map(fn ($p) => $absolute ? $base.'/storage/'.$p : $disk->url($p))->all();
    }

    public function fromLabel(): string
    {
        return $this->from_name ?: ($this->shareLink?->label ?: 'Someone');
    }
}
