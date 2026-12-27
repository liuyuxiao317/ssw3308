<?php

namespace App\Exceptions;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;


class ApiErrorRenderer
{
    public function __invoke(Throwable $exception, Request $request): ?JsonResponse
    {
        if (! $request->is('api/*')) {
            return null;
        }

        $correlationId = (string) ($request->attributes->get('correlation_id') ?? Str::uuid());
        $details = null;

        if ($exception instanceof ValidationException) {
            [$status, $code, $message] = [422, 'validation_failed', 'The given data was invalid.'];
            $details = $exception->errors();
        } elseif ($exception instanceof EventFullException) {
            [$status, $code, $message] = [409, 'event_full', $exception->getMessage()];
            $details = ['event_id' => $exception->eventId];
        } elseif ($exception instanceof DuplicateRegistrationException) {
            [$status, $code, $message] = [409, 'duplicate_registration', $exception->getMessage()];
            $details = ['event_id' => $exception->eventId];
        } elseif ($exception instanceof AuthenticationException) {
            [$status, $code, $message] = [401, 'unauthenticated', 'Unauthenticated.'];
        } elseif ($exception instanceof AuthorizationException) {
            [$status, $code, $message] = [403, 'forbidden', 'This action is unauthorized.'];
        } elseif ($exception instanceof ModelNotFoundException || $exception instanceof NotFoundHttpException) {
            [$status, $code, $message] = [404, 'not_found', 'Resource not found.'];
        } elseif ($exception instanceof MethodNotAllowedHttpException) {
            [$status, $code, $message] = [405, 'method_not_allowed', 'Method not allowed for this endpoint.'];
        } elseif ($exception instanceof ThrottleRequestsException) {
            [$status, $code, $message] = [429, 'too_many_requests', 'Too many requests. Please try again later.'];
        } elseif ($exception instanceof HttpExceptionInterface) {
            // Laravel converts AuthorizationException to AccessDeniedHttpException
            // before custom render callbacks run, so map HTTP exceptions by status.
            $status = $exception->getStatusCode();

            [$code, $message] = match ($status) {
                401 => ['unauthenticated', 'Unauthenticated.'],
                403 => ['forbidden', 'This action is unauthorized.'],
                404 => ['not_found', 'Resource not found.'],
                405 => ['method_not_allowed', 'Method not allowed for this endpoint.'],
                419 => ['csrf_token_mismatch', 'CSRF token mismatch.'],
                429 => ['too_many_requests', 'Too many requests. Please try again later.'],
                default => ['http_error', 'The request could not be processed.'],
            };
        } else {
          
            [$status, $code, $message] = [500, 'server_error', 'An unexpected error occurred.'];
        }

        $error = [
            'code' => $code,
            'message' => $message,
        ];

        if ($details !== null) {
            $error['details'] = $details;
        }

        $error['correlation_id'] = $correlationId;

        return response()
            ->json(['error' => $error], $status)
            ->header('X-Correlation-ID', $correlationId);
    }
}
