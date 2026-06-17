<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateWatchlistRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'status'     => ['sometimes', 'in:to_watch,watching,watched'],
            'rating'     => ['sometimes', 'nullable', 'integer', 'min:1', 'max:10'],
            'notes'      => ['sometimes', 'nullable', 'string'],
            'watched_at' => ['sometimes', 'nullable', 'date'],
        ];
    }
}
