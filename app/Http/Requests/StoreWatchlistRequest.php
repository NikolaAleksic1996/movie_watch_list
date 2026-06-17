<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreWatchlistRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'imdb_id' => ['required_without:title', 'nullable', 'string'],
            'title'   => ['required_without:imdb_id', 'nullable', 'string'],
            'year'    => ['sometimes', 'nullable', 'string', 'max:4'],
            'status'  => ['sometimes', 'in:to_watch,watching,watched'],
            'rating'  => ['sometimes', 'nullable', 'integer', 'min:1', 'max:10'],
            'notes'   => ['sometimes', 'nullable', 'string'],
        ];
    }
}
