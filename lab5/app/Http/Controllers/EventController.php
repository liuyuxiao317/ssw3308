<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreEventRequest;
use App\Http\Requests\UpdateEventRequest;
use App\Models\Event;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class EventController extends Controller
{
    public const CATEGORIES = ['Sports', 'Technology', 'Academic', 'Culture'];

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:120'],
            'category' => ['nullable', Rule::in(self::CATEGORIES)],
            'availability' => ['nullable', Rule::in(['available', 'full'])],
            'status' => ['nullable', Rule::in(['draft', 'open', 'closed'])],
            'upcoming' => ['nullable', 'boolean'],
        ]);

        $events = Event::query()
            ->withCount('registrations')
            ->when($filters['q'] ?? null, function ($query, string $search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('title', 'like', "%{$search}%")
                        ->orWhere('venue', 'like', "%{$search}%");
                });
            })
            ->when($filters['category'] ?? null, fn ($query, string $category) => $query->where('category', $category))
            ->when($filters['availability'] ?? null, function ($query, string $availability): void {
                $operator = $availability === 'full' ? '>=' : '<';
                $query->whereRaw(
                    "(select count(*) from registrations where registrations.event_id = events.id) {$operator} events.capacity"
                );
            })
            ->when($filters['status'] ?? null, fn ($query, string $status) => $query->where('status', $status))
            ->when($request->boolean('upcoming'), fn ($query) => $query->upcoming())
            ->orderBy('starts_at')
            ->paginate(9)
            ->withQueryString();

        return view('events.index', [
            'events' => $events,
            'filters' => $filters,
        ]);
    }

    /**
     * JSON endpoint for the availability widget (Lab 5, Task 4).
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
        $event = Event::create($request->validated());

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
        return view('events.edit', [
            'event' => $event,
        ]);
    }

    public function update(UpdateEventRequest $request, Event $event): RedirectResponse
    {
        $event->update($request->validated());

        return redirect()
            ->route('events.show', $event)
            ->with('status', 'Event updated.');
    }

    public function destroy(Event $event): RedirectResponse
    {
        $event->delete();

        return redirect()
            ->route('events.index')
            ->with('status', 'Event deleted.');
    }
}
