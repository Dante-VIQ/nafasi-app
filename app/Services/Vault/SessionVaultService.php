<?php
// app/Services/Vault/SessionVaultService.php

namespace App\Services\Vault;

use App\Models\TempSessionVault;

class SessionVaultService
{
    /**
     * Store a temporary snapshot of an active emergency session.
     */
    public function store(array $data): TempSessionVault
    {
        return TempSessionVault::create($data);
    }

    /**
     * Retrieve the latest snapshot for a session.
     */
    public function getLatest(string $sessionId): ?TempSessionVault
    {
        return TempSessionVault::where('session_id', $sessionId)
            ->where('expires_at', '>', now())
            ->latest()
            ->first();
    }

    /**
     * Get all active snapshots.
     */
    public function getActive(): array
    {
        return TempSessionVault::where('expires_at', '>', now())
            ->latest()
            ->take(50)
            ->get()
            ->toArray();
    }

    /**
     * Purge expired sessions.
     */
    public function purgeExpired(): int
    {
        return TempSessionVault::where('expires_at', '<', now())->delete();
    }
}
