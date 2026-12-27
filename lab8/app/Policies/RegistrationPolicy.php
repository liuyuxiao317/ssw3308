<?php

namespace App\Policies;

use App\Models\Registration;
use App\Models\User;

class RegistrationPolicy
{
    /**
     * Only students register; organisers manage events instead.
     */
    public function create(User $user): bool
    {
        return $user->isStudent();
    }

    /**
     * A student may view their own registration. The organiser who owns the
     * event may view it too.
     */
    public function view(User $user, Registration $registration): bool
    {
        if ((int) $registration->user_id === (int) $user->getKey()) {
            return true;
        }

        return $user->isOrganizer()
            && $registration->event !== null
            && (int) $registration->event->user_id === (int) $user->getKey();
    }

    public function delete(User $user, Registration $registration): bool
    {
        return (int) $registration->user_id === (int) $user->getKey();
    }
}
