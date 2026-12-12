<?php

namespace App\Actions\Users;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

final class UpdateUser
{
    /**
     * @param  array{name?: string, email?: string, password?: string, is_active?: bool}  $attributes
     */
    public function handle(User $user, array $attributes): User
    {
        return DB::transaction(function () use ($user, $attributes): User {
            $signOut = isset($attributes['password']) || ($attributes['is_active'] ?? true) === false;

            if (isset($attributes['password'])) {
                $attributes['password'] = Hash::make($attributes['password']);
            }

            $user->update($attributes);

            if ($signOut) {
                $user->tokens()->delete();
            }

            return $user;
        });
    }
}
