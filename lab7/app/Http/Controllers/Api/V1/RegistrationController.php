<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreSelfRegistrationRequest;
use App\Http\Resources\EventResource;
use App\Http\Resources\RegistrationResource;
use App\Models\Event;
use App\Models\Registration;
use App\Services\AuditLogger;
use App\Services\RegistrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

/**
 * A student registers themselves for an event (Lab 7, Task 4).
 * The identity comes from the authenticated account, never from the payload.
 */
class RegistrationController extends Controller
{
    public function __construct(
        private readonly RegistrationService $service,
        private readonly AuditLogger $audit,
    ) {
    }

    public function index(Request $request): AnonymousResourceCollection
    {
        $registrations = Registration::query()
            ->where('user_id', $request->user()->getKey())
            ->with('event')
            ->latest()
            ->paginate(10)
            ->withQueryString();

        return RegistrationResource::collection($registrations);
    }

    public function show(Registration $registration): RegistrationResource
    {
        Gate::authorize('view', $registration);

        $registration->load('event');

        return new RegistrationResource($registration);
    }

    public function store(StoreSelfRegistrationRequest $request, Event $event): JsonResponse
    {
        Gate::authorize('create', Registration::class);

        $user = $request->user();

        $registration = $this->service->register($event, [
            'user_id' => $user->getKey(),
            'name' => $user->name,
            'email' => $user->email,
            'attendance_mode' => $request->validated('attendance_mode'),
        ]);

        $this->audit->record('registration.created', (int) $user->getKey(), (int) $registration->getKey(), [
            'event_id' => (int) $event->getKey(),
        ]);

        $registration->load('event');

        return response()->json([
            'data' => new RegistrationResource($registration),
            'event' => new EventResource($event->loadCount('registrations')),
        ], 201);
    }
}
