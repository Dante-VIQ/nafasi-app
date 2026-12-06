<?php
// app/Services/Audit/AuditService.php

namespace App\Services\Audit;

use App\Models\AuditLog;

class AuditService
{
    /**
     * Record an audit event.
     */
    public function log(
        string $action,
        ?string $modelType = null,
        ?int $modelId = null,
        array $metadata = []
    ): AuditLog {
        $user = auth()->user();

        // Sanitize metadata — never log passwords, tokens, or full personal data
        $metadata = $this->sanitizeMetadata($metadata);

        return AuditLog::create([
            'tenant_id'   => tenant()?->id,
            'user_id'     => $user?->id,
            'user_name'   => $user?->name,
            'user_role'   => $user?->primary_role,
            'action'      => $action,
            'model_type'  => $modelType,
            'model_id'    => $modelId,
            'metadata'    => $metadata,
            'ip_address'  => request()->ip(),
            'user_agent'  => request()->userAgent(),
        ]);
    }

    /**
     * Remove sensitive fields from metadata before logging.
     */
    protected function sanitizeMetadata(array $metadata): array
    {
        $forbidden = [
            'password', 'password_confirmation', 'current_password',
            'token', 'api_key', 'secret', 'authorization',
        ];

        foreach ($forbidden as $field) {
            unset($metadata[$field]);
        }

        return $metadata;
    }
}