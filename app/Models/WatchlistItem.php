<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WatchlistItem extends Model
{
    protected $fillable = [
        'user_id',
        'imdb_id',
        'title',
        'year',
        'genre',
        'director',
        'plot',
        'poster',
        'imdb_rating',
        'runtime',
        'status',
        'rating',
        'notes',
        'watched_at',
    ];

    protected $casts = [
        'watched_at' => 'datetime',
        'rating' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
