<?php

namespace App\Services;

use App\Models\Event;
use App\Models\Registration;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class RegistrationService
{
    
    public function register(Event $event, array $data): Registration
    {
        return DB::transaction(function () use ($event, $data) {
            $locked = Event::query()->lockForUpdate()->findOrFail($event->getKey());

            if ($locked->registrations()->where('email', $data['email'])->exists()) {
                throw ValidationException::withMessages([
                    'email' => 'This email is already registered for this event.',
                ]);
            }

            if ($locked->registrations()->count() >= $locked->capacity) {
                throw ValidationException::withMessages([
                    'event_id' => 'This event is full.',
                ]);
            }

            $registration = $locked->registrations()->create($data);

            $this->afterCreate($registration);

            return $registration;
        });
    }

    /**
     * Seam used by the rollback test to fail after the insert has happened.
     */
    protected function afterCreate(Registration $registration): void
    {
        //
    }
}
