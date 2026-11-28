<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MoveTask extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['due_on' => 'date', 'is_guess' => 'boolean', 'done' => 'boolean'];
    }
}
