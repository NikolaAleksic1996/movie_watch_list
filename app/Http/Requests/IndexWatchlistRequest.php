<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class IndexWatchlistRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status'   => ['sometimes', 'in:to_watch,watching,watched'],
            'genre'    => ['sometimes', 'string'],
            'search'   => ['sometimes', 'string'],
            'per_page' => ['sometimes', 'integer', 'min:1', 'max:100'],
        ];
    }
}
