<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\User;

class CommentPolicy
{
    public function update(User $user, Comment $item): bool
    {
        return $user->id === $item->user_id;
    }

    public function delete(User $user, Comment $item): bool
    {
        return $this->update($user, $item) || $user->id === $item->track?->user_id;
    }
}
