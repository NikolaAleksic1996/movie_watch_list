<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WatchlistItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'imdb_id'     => $this->imdb_id,
            'title'       => $this->title,
            'year'        => $this->year,
            'genre'       => $this->genre,
            'director'    => $this->director,
            'plot'        => $this->plot,
            'poster'      => $this->poster,
            'imdb_rating' => $this->imdb_rating,
            'runtime'     => $this->runtime,
            'status'      => $this->status,
            'rating'      => $this->rating,
            'notes'       => $this->notes,
            'watched_at'  => $this->watched_at?->toDateString(),
            'added_at'    => $this->created_at->toDateTimeString(),
        ];
    }
}
