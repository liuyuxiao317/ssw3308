<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin \App\Models\Event
 */
class EventResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $registered = $this->registrations_count ?? $this->registrations()->count();

        return [
            'id' => $this->id,
            'user_id' => $this->user_id,
            'title' => $this->title,
            'description' => $this->description,
            'category' => $this->category,
            'starts_at' => $this->starts_at->toIso8601String(),
            'starts_at_label' => $this->starts_at->format('Y-m-d H:i'),
            'venue' => $this->venue,
            'capacity' => $this->capacity,
            'registered' => $registered,
            'seats_left' => max(0, $this->capacity - $registered),
            'full' => $registered >= $this->capacity,
            'status' => $this->status,
        ];
    }
}
