<?php
// app/Services/Export/DataExportService.php

namespace App\Services\Export;

use App\Models\Tenant\Facility;
use App\Models\Tenant\Appointment;
use App\Models\Tenant\Referral;
use App\Models\Tenant\EmergencyDispatch;
use App\Models\Tenant\MissingPersonAlert;
use App\Models\Tenant\SightingReport;
use Illuminate\Support\Facades\Storage;

class DataExportService
{
    /**
     * Export all tenant data as JSON.
     */
    public function exportTenantJson(string $tenantId): string
    {
        tenancy()->initialize($tenantId);

        $data = [
            'exported_at'      => now()->toISOString(),
            'tenant_id'        => $tenantId,
            'facilities'       => Facility::all()->toArray(),
            'appointments'     => Appointment::all()->toArray(),
            'referrals'        => Referral::all()->toArray(),
            'emergency_dispatches' => EmergencyDispatch::all()->toArray(),
            'missing_person_alerts' => MissingPersonAlert::all()->toArray(),
            'sighting_reports' => SightingReport::all()->toArray(),
        ];

        tenancy()->end();

        $filename = "exports/{$tenantId}-" . now()->format('Y-m-d-H-i-s') . '.json';
        Storage::put($filename, json_encode($data, JSON_PRETTY_PRINT));

        return $filename;
    }

    /**
     * Export specific data type as CSV.
     */
    public function exportCsv(string $tenantId, string $type): string
    {
        tenancy()->initialize($tenantId);

        $data = match($type) {
            'facilities'   => Facility::all(),
            'appointments' => Appointment::all(),
            'referrals'    => Referral::all(),
            'dispatches'   => EmergencyDispatch::all(),
            default        => collect([]),
        };

        tenancy()->end();

        $filename = "exports/{$tenantId}-{$type}-" . now()->format('Y-m-d-H-i-s') . '.csv';
        $handle = fopen(storage_path('app/' . $filename), 'w');

        if ($data->isNotEmpty()) {
            // Header row
            fputcsv($handle, array_keys($data->first()->toArray()));

            // Data rows
            foreach ($data as $row) {
                fputcsv($handle, $row->toArray());
            }
        }

        fclose($handle);
        return $filename;
    }

    /**
     * Get all available export types.
     */
    public static function exportTypes(): array
    {
        return [
            'facilities'   => 'Facilities',
            'appointments' => 'Appointments',
            'referrals'    => 'Referrals',
            'dispatches'   => 'Emergency Dispatches',
        ];
    }
}