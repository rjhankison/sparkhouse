<?php

namespace App\Filament\Concerns;

use App\Models\User;

/** Rich's house areas (rooms, design, sharing, finds, groceries, move tasks): friends don't see them. */
trait OwnerOnly
{
    public static function canAccess(): bool
    {
        return User::viewerIsOwner();
    }
}
