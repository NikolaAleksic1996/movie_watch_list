<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class OmdbService
{
    private string $apiKey;
    private string $baseUrl;

    public function __construct()
    {
        $this->apiKey = config('services.omdb.key');
        $this->baseUrl = config('services.omdb.url');
    }

    public function findByImdbId(string $imdbId): array
    {
        return $this->fetch(['i' => $imdbId]);
    }

    public function findByTitle(string $title, ?string $year = null): array
    {
        $params = ['t' => $title];

        if ($year) {
            $params['y'] = $year;
        }

        return $this->fetch($params);
    }

    private function fetch(array $params): array
    {
        try {
            $response = Http::timeout(10)->get($this->baseUrl, array_merge($params, [
                'apikey' => $this->apiKey,
                'type'   => 'movie',
            ]));
        } catch (ConnectionException $e) {
            throw new RuntimeException('Could not connect to OMDb API.');
        }

        $data = $response->json();

        if (! $response->successful() || ($data['Response'] ?? 'False') === 'False') {
            throw new RuntimeException($data['Error'] ?? 'Movie not found.');
        }

        return $this->normalize($data);
    }

    private function normalize(array $data): array
    {
        return [
            'imdb_id'     => $data['imdbID'] ?? null,
            'title'       => $data['Title'] ?? null,
            'year'        => $data['Year'] ?? null,
            'genre'       => $data['Genre'] ?? null,
            'director'    => $data['Director'] ?? null,
            'plot'        => $data['Plot'] ?? null,
            'poster'      => ($data['Poster'] !== 'N/A') ? $data['Poster'] : null,
            'imdb_rating' => ($data['imdbRating'] !== 'N/A') ? $data['imdbRating'] : null,
            'runtime'     => ($data['Runtime'] !== 'N/A') ? $data['Runtime'] : null,
        ];
    }
}
