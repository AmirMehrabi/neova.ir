<?php

namespace App\Policies;

use App\Models\Playlist;
use App\Models\User;

class PlaylistPolicy
{
    public function update(User $user, Playlist $item): bool
    {
        return $user->id === $item->user_id;
    }

    public function view(?User $user, Playlist $item): bool
    {
        return Playlist::visible($user)->whereKey($item)->exists();
    }
}
