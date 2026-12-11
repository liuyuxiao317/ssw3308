<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\EventResource;
use App\Models\Event;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class EventController extends Controller
{
    
    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', Rule::in(['Sports', 'Technology', 'Academic', 'Culture'])],
            'availability' => ['nullable', Rule::in(['available', 'full'])],
            'status' => ['nullable', Rule::in(['draft', 'open', 'closed'])],
            'upcoming' => ['nullable', 'boolean'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $filters['upcoming'] = $request->boolean('upcoming');

        $events = Event::query()
            ->withCount('registrations')
            ->filter($filters)
            ->orderBy('starts_at')
            ->paginate(9)
            ->withQueryString();

        return EventResource::collection($events);
    }

    public function show(Event $event): EventResource
    {
        $event->loadCount('registrations');

        return new EventResource($event);
    }
}
