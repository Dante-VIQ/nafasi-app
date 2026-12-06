<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Tenant\MotorbikeRider;
use App\Models\Tenant\EmergencyDispatch;
use Illuminate\Http\Request;

class RiderApiController extends Controller
{
    /**
     * Get active dispatches for a rider.
     */
    public function myDispatches(Request $request)
    {
        $riderId = $request->header('X-Rider-ID');
        if (!$riderId) {
            return response()->json(['error' => 'Rider ID required'], 400);
        }

        $dispatches = EmergencyDispatch::where('rider_id', $riderId)
        ->whereIn('status', ['dispatched', 'responder_en_route', 'at_patient', 'en_route_facility'])
        ->latest()
        ->get()
        ->map(fn($d) => [
            'id'             => $d->id,
            'emergency_type' => $d->emergency_type,
            'status'         => $d->status,
            'pickup_location' => $d->patient_location_description,
            'latitude'       => $d->patient_latitude,
            'longitude'      => $d->patient_longitude,
            'created_at'     => $d->created_at->toISOString(),
        ]);

        return response()->json(['success' => true, 'dispatches' => $dispatches]);
    }

    /**
     * Update rider status.
     */
    public function updateStatus(Request $request)
    {
        $riderId = $request->header('X-Rider-ID');
        $rider = MotorbikeRider::findOrFail($riderId);

        $validated = $request->validate([
            'status' => 'required|in:available,on_dispatch,offline',
            'latitude'  => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
        ]);

        $rider->update([
            'status' => $validated['status'],
            'current_latitude' => $validated['latitude'] ?? $rider->current_latitude,
            'current_longitude' => $validated['longitude'] ?? $rider->current_longitude,
        ]);

        return response()->json(['success' => true, 'status' => $rider->status]);
    }
}
