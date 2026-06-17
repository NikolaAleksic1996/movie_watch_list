<?php

namespace App\Policies;

use App\Models\User;
use App\Models\WatchlistItem;

class WatchlistItemPolicy
{
    public function view(User $user, WatchlistItem $watchlistItem): bool
    {
        return $user->id === $watchlistItem->user_id;
    }

    public function update(User $user, WatchlistItem $watchlistItem): bool
    {
        return $user->id === $watchlistItem->user_id;
    }

    public function delete(User $user, WatchlistItem $watchlistItem): bool
    {
        return $user->id === $watchlistItem->user_id;
    }
}
