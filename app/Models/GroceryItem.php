<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GroceryItem extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['got' => 'boolean', 'is_guess' => 'boolean'];
    }
}
