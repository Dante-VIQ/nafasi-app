<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Tenant\CommunityResponder;
use App\Models\Tenant\MotorbikeRider;
use App\Models\Tenant\EmergencyDispatch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ResponderApiController extends Controller
{
    /**
     * Get all dispatches assigned to a responder.
     * Responder ID passed in request header.
     */
    public function myDispatches(Request $request)
    {
        $responderId = $request->header('X-Responder-ID');
        if (!$responderId) {
            return response()->json(['error' => 'Responder ID required'], 400);
        }

        $dispatches = EmergencyDispatch::where('responder_id', $responderId)
        ->whereIn('status', ['dispatched', 'responder_en_route', 'at_patient', 'en_route_facility'])
        ->with(['facility'])
        ->latest()
        ->get()
        ->map(fn($d) => [
            'id'             => $d->id,
            'emergency_type' => $d->emergency_type,
            'urgency'        => $d->urgency,
            'status'         => $d->status,
            'patient_location_description' => $d->patient_location_description,
            'latitude'       => $d->patient_latitude,
            'longitude'      => $d->patient_longitude,
            'facility_name'  => $d->facility?->name,
            'created_at'     => $d->created_at->toISOString(),
        ]);

        return response()->json(['success' => true, 'dispatches' => $dispatches]);
    }

    /**
     * Update responder status.
     */
    public function updateStatus(Request $request)
    {
        $responderId = $request->header('X-Responder-ID');
        $responder = CommunityResponder::findOrFail($responderId);

        $validated = $request->validate([
            'status' => 'required|in:available,responding,offline',
            'latitude'  => 'nullable|numeric',
            'longitude' => 'nullable|numeric',
        ]);

        $responder->update([
            'status' => $validated['status'],
            'current_latitude' => $validated['latitude'] ?? $responder->current_latitude,
            'current_longitude' => $validated['longitude'] ?? $responder->current_longitude,
        ]);

        return response()->json(['success' => true, 'status' => $responder->status]);
    }

    /**
     * Responder confirms arrival at patient.
     */
    public function confirmArrival(Request $request, $dispatchId)
    {
        $responderId = $request->header('X-Responder-ID');
        $dispatch = EmergencyDispatch::where('id', $dispatchId)
        ->where('responder_id', $responderId)
        ->firstOrFail();

        $dispatch->update([
            'status' => 'at_patient',
            'responder_reached_patient_at' => now(),
        ]);

        return response()->json(['success' => true]);
    }

    /**
     * Responder confirms patient delivered to facility.
     */
    public function confirmFacilityArrival(Request $request, $dispatchId)
    {
        $dispatch = EmergencyDispatch::findOrFail($dispatchId);
        $dispatch->update([
            'status' => 'at_facility',
            'patient_reached_facility_at' => now(),
        ]);

        return response()->json(['success' => true]);
    }
}
