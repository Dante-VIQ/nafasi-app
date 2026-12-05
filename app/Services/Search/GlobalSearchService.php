<?php
// app/Services/Search/GlobalSearchService.php

namespace App\Services\Search;

use App\Models\Tenant\Facility;
use App\Models\Tenant\MissingPersonAlert;
use App\Models\SurgeAlert;

class GlobalSearchService
{
    /**
     * Perform a global search across all discoverable content.
     */
    public function search(string $query): array
    {
        $query = trim($query);
        if (strlen($query) < 2) {
            return [];
        }

        $facilities = $this->searchFacilities($query);
        $alerts = $this->searchAlerts($query);
        $surge = $this->searchSurgeAlerts($query);

        return [
            'facilities' => $facilities,
            'alerts'     => $alerts,
            'surge'      => $surge,
            'total'      => count($facilities) + count($alerts) + count($surge),
        ];
    }

    /**
     * Search facilities by name, type, or capabilities.
     */
    protected function searchFacilities(string $query): array
    {
        return Facility::where('is_active', true)
            ->where('registration_status', 'approved')
            ->where(function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                  ->orWhere('facility_type', 'like', "%{$query}%")
                  ->orWhere('city', 'like', "%{$query}%")
                  ->orWhere('county', 'like', "%{$query}%");
            })
            ->take(10)
            ->get()
            ->map(fn($facility) => [
                'type'          => 'facility',
                'id'            => $facility->id,
                'name'          => $facility->name,
                'facility_type' => $facility->facility_type,
                'location'      => $facility->city . ', ' . $facility->county,
                'congestion'    => $facility->congestion_status ?? 'unknown',
            ])
            ->toArray();
    }

    /**
     * Search missing person alerts.
     */
    protected function searchAlerts(string $query): array
    {
        return MissingPersonAlert::where('status', 'active')
            ->where(function ($q) use ($query) {
                $q->where('name', 'like', "%{$query}%")
                  ->orWhere('description', 'like', "%{$query}%");
            })
            ->take(5)
            ->get()
            ->map(fn($alert) => [
                'type'        => 'missing_person',
                'id'          => $alert->id,
                'name'        => $alert->name,
                'description' => $alert->description,
                'last_seen'   => $alert->last_seen_location,
            ])
            ->toArray();
    }

    /**
     * Search surge alerts.
     */
    protected function searchSurgeAlerts(string $query): array
    {
        return SurgeAlert::where('is_active', true)
            ->where(function ($q) use ($query) {
                $q->where('alert_type', 'like', "%{$query}%")
                  ->orWhere('message', 'like', "%{$query}%");
            })
            ->take(5)
            ->get()
            ->map(fn($alert) => [
                'type'        => 'surge',
                'id'          => $alert->id,
                'alert_type'  => $alert->alert_type,
                'risk_level'  => $alert->risk_level,
                'message'     => $alert->message,
            ])
            ->toArray();
    }
}