<?php

namespace App\Http\Controllers;

use App\Exceptions\DuplicateRegistrationException;
use App\Exceptions\EventFullException;
use App\Http\Requests\StoreRegistrationRequest;
use App\Models\Event;
use App\Models\Registration;
use App\Services\AuditLogger;
use App\Services\RegistrationService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class RegistrationController extends Controller
{
    public function __construct(private readonly AuditLogger $audit)
    {
    }

    /**
     * A signed-in student registers themselves. Name and email come from the
     * account, so a tampered form cannot register somebody else.
     * Domain exceptions from the service become field errors for the Blade form.
     */
    public function store(StoreRegistrationRequest $request, RegistrationService $service): RedirectResponse
    {
        $data = $request->validated();

        $event = Event::findOrFail($data['event_id']);
        $user = $request->user();

        // Only student accounts may register (RegistrationPolicy@create).
        Gate::authorize('create', Registration::class);

        try {
            $registration = $service->register($event, [
                'user_id' => $user->getKey(),
                'name' => $user->name,
                'email' => $user->email,
                'attendance_mode' => $data['attendance_mode'],
            ]);
        } catch (DuplicateRegistrationException) {
            throw ValidationException::withMessages([
                'email' => 'This email is already registered for this event.',
            ]);
        } catch (EventFullException) {
            throw ValidationException::withMessages([
                'event_id' => 'This event is full.',
            ]);
        }

        $this->audit->record('registration.created', (int) $user->getKey(), (int) $registration->getKey(), [
            'event_id' => (int) $event->getKey(),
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

        // ...and only its owner may see it.
        abort_unless((int) $registration->user_id === (int) auth()->id(), 403);

        return view('registrations.success', [
            'registration' => $registration,
        ]);
    }
}
