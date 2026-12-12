<?php

namespace App\Actions\Auth;

use App\Models\User;
use Laravel\Sanctum\NewAccessToken;

final class IssueToken
{
    public const FULL_ACCESS = ['*'];

    /**
     * Abilities narrow a token down. They never add access that the user's roles do not give.
     *
     * @param  array<int, string>  $abilities
     */
    public function handle(User $user, string $name, array $abilities = self::FULL_ACCESS, ?int $days = null): NewAccessToken
    {
        return $user->createToken($name, $abilities, now()->addDays($days ?? config('api.token_days')));
    }
}
