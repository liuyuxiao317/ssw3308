<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'min:3', 'max:120'],
            'description' => ['required', 'string', 'max:2000'],
            'category' => ['required', Rule::in(['Sports', 'Technology', 'Academic', 'Culture'])],
            // Editing keeps the original date, so a past start time is allowed here.
            'starts_at' => ['required', 'date'],
            'venue' => ['required', 'string', 'max:120'],
            'capacity' => ['required', 'integer', 'min:1', 'max:1000'],
            'status' => ['required', Rule::in(['draft', 'open', 'closed'])],
        ];
    }
}
