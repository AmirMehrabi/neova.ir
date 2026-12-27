<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    public function update(User $user, User $item): bool
    {
        return $user->id === $item->id;
    }
}
