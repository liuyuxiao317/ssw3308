<?php

namespace App\Services;

use App\Exceptions\DuplicateRegistrationException;
use App\Exceptions\EventFullException;
use App\Models\Event;
use App\Models\Registration;
use Illuminate\Support\Facades\DB;

/**
 * Domain service for registrations (Lab 7, Task 1).
 *
 * Controllers only translate HTTP; the capacity, duplicate and transaction
 * rules live here and throw domain exceptions that the HTTP layer maps to
 * redirects (Blade) or 409 JSON (API).
 */
class RegistrationService
{
    /**
     * @param  array<string, mixed>  $data  name, email, attendance_mode and optionally user_id
     *
     * @throws DuplicateRegistrationException
     * @throws EventFullException
     */
    public function register(Event $event, array $data): Registration
    {
        return DB::transaction(function () use ($event, $data) {
            // Row lock closes the race between two visitors taking the last seat.
            $locked = Event::query()->lockForUpdate()->findOrFail($event->getKey());

            if ($locked->registrations()->where('email', $data['email'])->exists()) {
                throw new DuplicateRegistrationException((int) $locked->getKey());
            }

            if ($locked->registrations()->count() >= $locked->capacity) {
                throw new EventFullException((int) $locked->getKey());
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
