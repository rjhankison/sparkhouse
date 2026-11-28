<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ListingFeedback extends Model
{
    protected $table = 'listing_feedback';

    protected $guarded = [];

    /** Preset reasons for passing on a match. */
    public const REASONS = [
        'too_big' => 'Too big',
        'too_small' => 'Too small',
        'wrong_style' => 'Not my style',
        'wrong_color' => 'Wrong color or finish',
        'too_pricey' => 'Too pricey',
        'poor_quality' => 'Looks cheap or worn',
        'bad_photos' => 'Bad photos or no details',
        'too_far' => 'Too far away',
        'wrong_item' => "Not what I'm looking for",
        'have_one' => 'Already have one',
    ];

    protected function casts(): array
    {
        return ['reasons' => 'array'];
    }

    public function listing(): BelongsTo
    {
        return $this->belongsTo(Listing::class);
    }
}
