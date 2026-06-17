<?php

namespace App\Http\Controllers;

use App\Http\Requests\IndexWatchlistRequest;
use App\Http\Requests\StoreWatchlistRequest;
use App\Http\Requests\UpdateWatchlistRequest;
use App\Http\Resources\WatchlistItemResource;
use App\Models\WatchlistItem;
use App\Repositories\WatchlistRepository;
use App\Services\OmdbService;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class WatchlistController extends Controller
{
    public function __construct(
        private readonly OmdbService $omdb,
        private readonly WatchlistRepository $watchlist,
    ) {}

    public function index(IndexWatchlistRequest $request): AnonymousResourceCollection
    {
        $items = $this->watchlist->paginate(
            user: $request->user(),
            filters: $request->validated(),
            perPage: $request->integer('per_page', 15),
        );

        return WatchlistItemResource::collection($items);
    }

    public function store(StoreWatchlistRequest $request): JsonResponse
    {
        $validated = $request->validated();

        try {
            $movieData = isset($validated['imdb_id'])
                ? $this->omdb->findByImdbId($validated['imdb_id'])
                : $this->omdb->findByTitle($validated['title'], $validated['year'] ?? null);
        } catch (\RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        try {
            $item = $this->watchlist->create($request->user(), array_merge($movieData, [
                'status' => $validated['status'] ?? 'to_watch',
                'rating' => $validated['rating'] ?? null,
                'notes'  => $validated['notes'] ?? null,
            ]));
        } catch (UniqueConstraintViolationException) {
            return response()->json(['message' => 'This movie is already in your watchlist.'], 409);
        }

        return (new WatchlistItemResource($item))->response()->setStatusCode(201);
    }

    public function show(WatchlistItem $watchlistItem): WatchlistItemResource
    {
        $this->authorize('view', $watchlistItem);

        return new WatchlistItemResource($watchlistItem);
    }

    public function update(UpdateWatchlistRequest $request, WatchlistItem $watchlistItem): WatchlistItemResource
    {
        $this->authorize('update', $watchlistItem);

        $item = $this->watchlist->update($watchlistItem, $request->validated());

        return new WatchlistItemResource($item);
    }

    public function destroy(WatchlistItem $watchlistItem): JsonResponse
    {
        $this->authorize('delete', $watchlistItem);

        $this->watchlist->delete($watchlistItem);

        return response()->json(null, 204);
    }
}
