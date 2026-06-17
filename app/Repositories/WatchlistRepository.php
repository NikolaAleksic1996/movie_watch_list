<?php

namespace App\Repositories;

use App\Models\User;
use App\Models\WatchlistItem;
use Illuminate\Pagination\LengthAwarePaginator;

class WatchlistRepository
{
    public function paginate(User $user, array $filters, int $perPage): LengthAwarePaginator
    {
        $query = $user->watchlistItems()->latest();

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        if (! empty($filters['genre'])) {
            $query->where('genre', 'like', '%' . $filters['genre'] . '%');
        }

        if (! empty($filters['search'])) {
            $query->where('title', 'like', '%' . $filters['search'] . '%');
        }

        return $query->paginate($perPage);
    }

    public function create(User $user, array $data): WatchlistItem
    {
        return $user->watchlistItems()->create($data);
    }

    public function update(WatchlistItem $item, array $data): WatchlistItem
    {
        if (isset($data['status']) && $data['status'] === 'watched' && ! $item->watched_at) {
            $data['watched_at'] = $data['watched_at'] ?? now();
        }

        $item->update($data);

        return $item->fresh();
    }

    public function delete(WatchlistItem $item): void
    {
        $item->delete();
    }
}
