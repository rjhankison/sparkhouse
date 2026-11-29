<?php

namespace App\Support;

use App\Models\User;

/**
 * Friends know the app as Upthrift; Rich's own app is Sparkhouse. A browser that a friend has used
 * (or opened from a friend's email or invite) keeps an "upthrift" cookie, so the sign-in page matches too.
 */
class Brand
{
    public const FRIENDS = 'Upthrift';

    public const OWNER = 'Sparkhouse';

    public const COOKIE = 'upthrift';

    public static function forFriends(): bool
    {
        $u = User::viewer();
        if ($u) {
            return ! $u->isOwner();
        }

        return request()->cookies->has(self::COOKIE) || request()->query('brand') === 'upthrift';
    }

    public static function name(): string
    {
        return self::forFriends() ? self::FRIENDS : self::OWNER;
    }
}
