<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Organiser authorisation arrives in Lab 7.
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
            'starts_at' => ['required', 'date', 'after:now'],
            'venue' => ['required', 'string', 'max:120'],
            'capacity' => ['required', 'integer', 'min:1', 'max:1000'],
            'status' => ['required', Rule::in(['draft', 'open', 'closed'])],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'starts_at.after' => 'A new event must start in the future.',
        ];
    }
}
