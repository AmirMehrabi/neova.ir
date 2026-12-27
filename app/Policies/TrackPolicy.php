<?php

namespace App\Policies;

use App\Models\Track;
use App\Models\User;

class TrackPolicy
{
    public function update(User $user, Track $item): bool
    {
        return $user->role === 'admin' || ($item->artist ? $item->artist->manages($user) : $user->id === $item->user_id);
    }

    public function view(?User $user, Track $item): bool
    {
        return Track::visible($user)->whereKey($item)->exists();
    }
}
