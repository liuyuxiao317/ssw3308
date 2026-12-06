<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRegistrationRequest;
use App\Models\Event;
use App\Models\Registration;
use App\Services\RegistrationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class RegistrationController extends Controller
{
    /**
     * Validation runs first (Form Request); capacity and duplicates are then
     * checked inside a database transaction by the service.
     */
    public function store(StoreRegistrationRequest $request, RegistrationService $service): RedirectResponse
    {
        $data = $request->validated();

        $event = Event::findOrFail($data['event_id']);

        $registration = $service->register($event, [
            'name' => $data['name'],
            'email' => $data['email'],
            'attendance_mode' => $data['attendance_mode'],
        ]);

        return redirect()
            ->route('registrations.success')
            ->with('registration_id', $registration->getKey());
    }

    public function success(): View
    {
        $id = session('registration_id');

        // The confirmation page only exists for a registration made in this session.
        abort_if($id === null, 404);

        $registration = Registration::with('event')->findOrFail($id);

        return view('registrations.success', [
            'registration' => $registration,
        ]);
    }
}
