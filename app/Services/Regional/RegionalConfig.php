<?php
// app/Services/Regional/RegionalConfig.php

namespace App\Services\Regional;

class RegionalConfig
{
    protected string $region;

    public function __construct(?string $region = null)
    {
        // Default from tenant, env, or fallback to 'kenya'
        $this->region = $region
            ?? (tenant()?->country ? strtolower(tenant()->country) : null)
            ?? config('services.default_region', 'kenya');
    }

    /**
     * Get the full regional configuration array.
     */
    public function all(): array
    {
        return config("regions.{$this->region}", config('regions.kenya'));
    }

    /**
     * Get a specific key from the regional config.
     */
    public function get(string $key, mixed $default = null): mixed
    {
        return data_get($this->all(), $key, $default);
    }

    /**
     * Get the emergency number for a specific service.
     */
    public function emergencyNumber(string $service = 'general'): string
    {
        return $this->get("emergency.{$service}", '999');
    }

    /**
     * Get the healthcare level label.
     */
    public function healthcareLevel(int $level): string
    {
        return $this->get("healthcare_levels.{$level}", "Level {$level}");
    }

    /**
     * Get facility types for this region.
     */
    public function facilityTypes(): array
    {
        return $this->get('facility_types', []);
    }

    /**
     * Get supported languages.
     */
    public function languages(): array
    {
        return $this->get('languages', ['en' => 'English']);
    }

    /**
     * Get subscription price for a tier.
     */
    public function price(string $tier): mixed
    {
        return $this->get("pricing.{$tier}", 0);
    }

    /**
     * Get the currency code.
     */
    public function currency(): string
    {
        return $this->get('currency', 'USD');
    }

    /**
     * Switch to a different region at runtime.
     */
    public function setRegion(string $region): self
    {
        $this->region = strtolower($region);
        return $this;
    }
}