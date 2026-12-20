<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * The same email already registered for this event. Rendered as HTTP 409.
 */
class DuplicateRegistrationException extends RuntimeException
{
    public function __construct(public readonly int $eventId)
    {
        parent::__construct('This email is already registered for this event.');
    }
}
