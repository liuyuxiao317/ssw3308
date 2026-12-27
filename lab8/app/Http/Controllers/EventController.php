<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEventRequest;
use App\Http\Requests\UpdateEventRequest;
use App\Models\Event;
use App\Services\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class EventController extends Controller
{
    public const CATEGORIES = Event::CATEGORIES;

    public function __construct(private readonly AuditLogger $audit)
    {
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', Rule::in(self::CATEGORIES)],
            'availability' => ['nullable', Rule::in(['available', 'full'])],
            'status' => ['nullable', Rule::in(['draft', 'open', 'closed'])],
            'upcoming' => ['nullable', 'boolean'],
        ]);

        $filters['upcoming'] = $request->boolean('upcoming');

        $events = Event::query()
            ->withCount('registrations')
            ->filter($filters)
            ->orderBy('starts_at')
            ->paginate(9)
            ->withQueryString();

        return view('events.index', [
            'events' => $events,
            'filters' => $filters,
        ]);
    }

    /**
     * Blade page that hands the explorer subtree to Vue (Lab 6).
     */
    public function explorer(): View
    {
        return view('explorer', [
            'apiBase' => url('/api/v1'),
            'csrfToken' => csrf_token(),
        ]);
    }

    /**
     * JSON endpoint for the availability widget (Lab 5, Task 4). Public.
     */
    public function availability(Event $event): JsonResponse
    {
        $registered = $event->registrations()->count();

        return response()->json([
            'id' => $event->getKey(),
            'title' => $event->title,
            'capacity' => $event->capacity,
            'registered' => $registered,
            'seats_left' => max(0, $event->capacity - $registered),
            'full' => $registered >= $event->capacity,
            'status' => $event->status,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Event::class);

        return view('events.create', [
            'event' => new Event([
                'status' => 'draft',
                'category' => 'Academic',
                'capacity' => 30,
            ]),
        ]);
    }

    public function store(StoreEventRequest $request): RedirectResponse
    {
        Gate::authorize('create', Event::class);

        $event = Event::create([
            ...$request->validated(),
            'user_id' => $request->user()->getKey(),
        ]);

        $this->audit->record('event.created', (int) $request->user()->getKey(), (int) $event->getKey());

        return redirect()
            ->route('events.show', $event)
            ->with('status', 'Event created.');
    }

    public function show(Event $event): View
    {
        $event->loadCount('registrations');

        return view('events.show', [
            'event' => $event,
            'eventOptions' => Event::query()
                ->orderBy('starts_at')
                ->get(['id', 'title']),
        ]);
    }

    public function edit(Event $event): View
    {
        Gate::authorize('update', $event);

        return view('events.edit', [
            'event' => $event,
        ]);
    }

    public function update(UpdateEventRequest $request, Event $event): RedirectResponse
    {
        Gate::authorize('update', $event);

        $event->update($request->validated());

        $this->audit->record('event.updated', (int) $request->user()->getKey(), (int) $event->getKey());

        return redirect()
            ->route('events.show', $event)
            ->with('status', 'Event updated.');
    }

    public function destroy(Event $event): RedirectResponse
    {
        Gate::authorize('delete', $event);

        $eventId = (int) $event->getKey();
        $event->delete();

        $this->audit->record('event.deleted', (int) auth()->id(), $eventId);

        return redirect()
            ->route('events.index')
            ->with('status', 'Event deleted.');
    }
}
