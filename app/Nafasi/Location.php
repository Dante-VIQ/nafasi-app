<?php

namespace App\Nafasi;

use App\Nafasi\Models\Area;
use InvalidArgumentException;

/** Where the person is, for one search only. It is never stored. */
final class Location
{
    private function __construct(
        public readonly float $latitude,
        public readonly float $longitude,
        public readonly ?Area $area,
    ) {}

    public static function inArea(Area $area): self
    {
        return new self($area->latitude, $area->longitude, $area);
    }

    /** From a phone's GPS. The area is the nearest one we know of, if any is close. */
    public static function at(float $latitude, float $longitude): self
    {
        if (abs($latitude) > 90 || abs($longitude) > 180) {
            throw new InvalidArgumentException('Coordinates out of range.');
        }

        $area = Area::all()
            ->map(fn (Area $a) => [$a, self::distanceKm($latitude, $longitude, $a->latitude, $a->longitude)])
            ->filter(fn (array $pair) => $pair[1] <= config('nafasi.radius_km'))
            ->sortBy(fn (array $pair) => $pair[1])
            ->first()[0] ?? null;

        return new self($latitude, $longitude, $area);
    }

    public static function distanceKm(float $lat1, float $lng1, float $lat2, float $lng2): float
    {
        $a = sin(deg2rad($lat2 - $lat1) / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin(deg2rad($lng2 - $lng1) / 2) ** 2;

        return 12742 * asin(min(1, sqrt($a)));
    }
}
