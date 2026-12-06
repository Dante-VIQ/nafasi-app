<?php
// app/Services/Notification/NotificationService.php

namespace App\Services\Notification;

use App\Models\PlatformNotification;
use App\Models\Tenant;

class NotificationService
{
    /**
     * Send a notification to all tenants or a specific tenant.
     */
    public function send(
        string $title,
        string $message,
        string $type = 'info',
        ?string $targetType = 'all',
        ?string $targetId = null,
        ?\DateTime $expiresAt = null
    ): PlatformNotification {
        return PlatformNotification::create([
            'title'       => $title,
            'message'     => $message,
            'type'        => $type,
            'target_type' => $targetType,
            'target_id'   => $targetId,
            'expires_at'  => $expiresAt,
            'created_by'  => auth()->id(),
        ]);
    }

    /**
     * Get notifications for the current tenant.
     */
    public function getForTenant(string $tenantId): array
    {
        return PlatformNotification::active()
            ->where(function ($q) use ($tenantId) {
                $q->where('target_type', 'all')
                  ->orWhere(function ($sub) use ($tenantId) {
                      $sub->where('target_type', 'tenant')
                          ->where('target_id', $tenantId);
                  });
            })
            ->latest()
            ->take(20)
            ->get()
            ->toArray();
    }

    /**
     * Dismiss a notification for the current tenant.
     */
    public function dismiss(int $notificationId): void
    {
        PlatformNotification::findOrFail($notificationId)->update(['is_active' => false]);
    }
}