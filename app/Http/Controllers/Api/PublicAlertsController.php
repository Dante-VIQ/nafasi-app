<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SurgeAlert;
use App\Models\Tenant\MissingPersonAlert;
use Illuminate\Http\Request;

class PublicAlertsController extends Controller
{
    /**
     * Get all active public alerts (missing persons + surge warnings).
     */
    public function index(Request $request)
    {
        $tenantId = tenant()?->id ?? $request->tenant_id;

        $missingPersons = MissingPersonAlert::where('status', 'active')
            ->where('expires_at', '>', now())
            ->latest()
            ->take(20)
            ->get()
            ->map(fn($alert) => [
                'id'          => $alert->id,
                'type'        => 'missing_person',
                'name'        => $alert->name,
                'description' => $alert->description,
                'age_group'   => $alert->age_group,
                'gender'      => $alert->gender,
                'last_seen'   => $alert->last_seen_location,
                'photo_url'   => $alert->photo_path ? asset('storage/' . $alert->photo_path) : null,
                'suspect_photo_url' => $alert->suspect_photo_path ? asset('storage/' . $alert->suspect_photo_path) : null,
                'created_at'  => $alert->created_at->toISOString(),
            ]);

        $surgeAlerts = SurgeAlert::where('is_active', true)
            ->where(function($q) use ($tenantId) {
                $q->where('tenant_id', $tenantId)->orWhereNull('tenant_id');
            })
            ->get()
            ->map(fn($alert) => [
                'id'          => $alert->id,
                'type'        => 'surge',
                'alert_type'  => $alert->alert_type,
                'risk_level'  => $alert->risk_level,
                'message'     => $alert->message,
                'actions'     => $alert->recommended_actions,
                'start_date'  => $alert->expected_start_date?->toDateString(),
                'end_date'    => $alert->expected_end_date?->toDateString(),
            ]);

        return response()->json([
            'success' => true,
            'data'    => [
                'missing_persons' => $missingPersons,
                'surge_alerts'    => $surgeAlerts,
            ],
        ]);
    }

    /**
     * Get only missing person alerts (for mobile push notifications).
     */
    public function missingPersons()
    {
        $alerts = MissingPersonAlert::where('status', 'active')
            ->where('expires_at', '>', now())
            ->latest()
            ->take(10)
            ->get()
            ->map(fn($alert) => [
                'id'          => $alert->id,
                'name'        => $alert->name,
                'description' => $alert->description,
                'photo_url'   => $alert->photo_path ? asset('storage/' . $alert->photo_path) : null,
                'created_at'  => $alert->created_at->toISOString(),
            ]);

        return response()->json([
            'success' => true,
            'data'    => $alerts,
        ]);
    }
}