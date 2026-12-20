<?php

namespace App\Services;

use Illuminate\Support\Facades\Log;

/**
 * Writes audit lines with operation, user id and resource id only.
 * Passwords, tokens, session ids and full request bodies never reach the log.
 */
class AuditLogger
{
    /**
     * @param  array<string, mixed>  $extra  small, non-sensitive scalar details
     */
    public function record(string $operation, ?int $userId, ?int $resourceId, array $extra = []): void
    {
        Log::info('audit', array_merge([
            'operation' => $operation,
            'user_id' => $userId,
            'resource_id' => $resourceId,
        ], $extra));
    }
}
