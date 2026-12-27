<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreEventRequest;
use App\Http\Requests\UpdateEventRequest;
use App\Http\Resources\EventResource;
use App\Models\Event;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;


class EventController extends Controller
{
    public function __construct(private readonly AuditLogger $audit)
    {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', Rule::in(Event::CATEGORIES)],
            'availability' => ['nullable', Rule::in(['available', 'full'])],
            'status' => ['nullable', Rule::in(['draft', 'open', 'closed'])],
            'upcoming' => ['nullable', 'boolean'],
            // Allowlisted sort fields only; anything else is a 422.
            'sort' => ['nullable', Rule::in(['starts_at', 'title', 'capacity'])],
            'direction' => ['nullable', Rule::in(['asc', 'desc'])],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ]);

        $filters['upcoming'] = $request->boolean('upcoming');

        $events = Event::query()
            ->withCount('registrations')
            ->filter($filters)
            ->orderBy($filters['sort'] ?? 'starts_at', $filters['direction'] ?? 'asc')
            ->orderBy('id')
            ->paginate($filters['per_page'] ?? 9)
            ->withQueryString();

        return EventResource::collection($events);
    }

    public function show(Event $event): EventResource
    {
        $event->loadCount('registrations');

        return new EventResource($event);
    }

    public function store(StoreEventRequest $request): EventResource
    {
        Gate::authorize('create', Event::class);

        $event = Event::create([
            ...$request->validated(),
            'user_id' => $request->user()->getKey(),
        ]);

        $this->audit->record('event.created', (int) $request->user()->getKey(), (int) $event->getKey());

        return new EventResource($event->loadCount('registrations'));
    }

    public function update(UpdateEventRequest $request, Event $event): EventResource
    {
        Gate::authorize('update', $event);

        $event->update($request->validated());

        $this->audit->record('event.updated', (int) $request->user()->getKey(), (int) $event->getKey());

        return new EventResource($event->loadCount('registrations'));
    }

    public function destroy(Request $request, Event $event): Response
    {
        Gate::authorize('delete', $event);

        $eventId = (int) $event->getKey();
        $event->delete();

        $this->audit->record('event.deleted', (int) $request->user()->getKey(), $eventId);

        return response()->noContent();
    }
}
