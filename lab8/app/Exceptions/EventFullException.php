<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * The event has no seats left. Rendered as HTTP 409 on the API.
 */
class EventFullException extends RuntimeException
{
    public function __construct(public readonly int $eventId)
    {
        parent::__construct('This event is full.');
    }
}
