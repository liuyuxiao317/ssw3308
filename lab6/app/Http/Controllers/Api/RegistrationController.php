<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRegistrationRequest;
use App\Http\Resources\EventResource;
use App\Models\Event;
use App\Services\RegistrationService;
use Illuminate\Http\JsonResponse;

class RegistrationController extends Controller
{
    /**
     * JSON registration endpoint for the Vue client.
     *
     * Validation failures (including capacity and duplicates thrown by the
     * service) surface as a 422 with an `errors` map keyed by field, which the
     * RegistrationPanel maps back onto its inputs.
     */
    public function store(StoreRegistrationRequest $request, RegistrationService $service): JsonResponse
    {
        $data = $request->validated();

        $event = Event::findOrFail($data['event_id']);

        $registration = $service->register($event, [
            'name' => $data['name'],
            'email' => $data['email'],
            'attendance_mode' => $data['attendance_mode'],
        ]);

        $event->loadCount('registrations');

        return response()->json([
            'registration' => [
                'id' => $registration->getKey(),
                'name' => $registration->name,
                'email' => $registration->email,
                'attendance_mode' => $registration->attendance_mode,
            ],
            'event' => (new EventResource($event))->resolve(),
        ], 201);
    }
}
