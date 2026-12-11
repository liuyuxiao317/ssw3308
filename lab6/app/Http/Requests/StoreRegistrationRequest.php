<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Anonymous visitors may register their interest; authorisation is Lab 7.
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'string', 'email:rfc', 'max:150'],
            // Lab 4: the events table exists now, so the id is checked against it.
            'event_id' => ['required', 'integer', 'exists:events,id'],
            'attendance_mode' => ['required', Rule::in(['physical', 'online'])],
            'terms' => ['accepted'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'event_id.exists' => 'The selected event does not exist.',
            'terms.accepted' => 'You must accept the terms before registering.',
        ];
    }
}
