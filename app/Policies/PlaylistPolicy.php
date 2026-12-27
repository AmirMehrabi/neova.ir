<?php

namespace App\Policies;

use App\Models\Playlist;
use App\Models\User;

class PlaylistPolicy
{
    public function update(User $user, Playlist $item): bool
    {
        return $item->album ? $item->album->artist->manages($user) : $user->id === $item->user_id;
    }

    public function view(?User $user, Playlist $item): bool
    {
        return ($item->album && $item->album->artist->manages($user)) || Playlist::visible($user)->whereKey($item)->exists();
    }
}
