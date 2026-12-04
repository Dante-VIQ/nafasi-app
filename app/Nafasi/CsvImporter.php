<?php

namespace App\Nafasi;

use App\Nafasi\Models\Area;
use App\Nafasi\Models\Provider;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use RuntimeException;

/** Loads areas and providers from spreadsheets. A file with any bad row imports nothing. */
class CsvImporter
{
    private const AREA_COLUMNS = ['county', 'name', 'latitude', 'longitude'];

    private const PROVIDER_COLUMNS = [
        'code', 'name', 'type', 'county', 'latitude', 'longitude', 'phone', 'landmark',
        'capabilities', 'does_not_handle', 'payment', 'covers', 'open_24h', 'opens_at',
        'closes_at', 'verified_on', 'overflow_code',
    ];

    public function areas(string $path): int
    {
        $rows = $this->read($path, self::AREA_COLUMNS);

        return $this->transaction(function () use ($rows) {
            foreach ($rows as $line => $row) {
                $this->validate($row, [
                    'county' => 'required', 'name' => 'required',
                    'latitude' => 'required|numeric|between:-90,90',
                    'longitude' => 'required|numeric|between:-180,180',
                ], $line);

                Area::updateOrCreate(
                    ['county' => $row['county'], 'name' => $row['name']],
                    ['latitude' => $row['latitude'], 'longitude' => $row['longitude']],
                );
            }

            return count($rows);
        });
    }

    public function providers(string $path): int
    {
        $rows = $this->read($path, self::PROVIDER_COLUMNS);

        return $this->transaction(function () use ($rows) {
            $imported = [];
            $codes = [];

            foreach ($rows as $line => $row) {
                $row['capabilities'] = $this->list($row['capabilities']);
                $row['does_not_handle'] = $this->list($row['does_not_handle']);

                $this->validate($row, [
                    'code' => 'required', 'name' => 'required', 'type' => 'required', 'county' => 'required',
                    'latitude' => 'required|numeric|between:-90,90',
                    'longitude' => 'required|numeric|between:-180,180',
                    'phone' => ['required', 'regex:/^\+?[0-9 ]{3,20}$/'],
                    'capabilities' => 'required|array',
                    'capabilities.*' => 'in:'.implode(',', config('nafasi.capabilities')),
                    'does_not_handle.*' => 'in:'.implode(',', array_keys(config('nafasi.needs'))),
                    'open_24h' => 'nullable|in:0,1',
                    'opens_at' => 'nullable|date_format:H:i|required_with:closes_at',
                    'closes_at' => 'nullable|date_format:H:i|required_with:opens_at',
                    'verified_on' => 'nullable|date_format:Y-m-d|before_or_equal:today',
                ], $line);

                if (isset($codes[$row['code']])) {
                    throw new RuntimeException("Row {$line}: code [{$row['code']}] is already used on row {$codes[$row['code']]}.");
                }
                $codes[$row['code']] = $line;

                if ($row['opens_at'] !== '' && $row['opens_at'] === $row['closes_at']) {
                    throw new RuntimeException("Row {$line}: opening and closing time are the same. For round-the-clock set open_24h to 1.");
                }

                if (app()->isProduction() && str_starts_with($row['name'], 'DEMO')) {
                    throw new RuntimeException("Row {$line}: demo providers cannot be imported in production.");
                }

                $provider = Provider::updateOrCreate(['code' => $row['code']], [
                    'name' => $row['name'], 'type' => $row['type'], 'county' => $row['county'],
                    'latitude' => $row['latitude'], 'longitude' => $row['longitude'],
                    'phone' => $row['phone'], 'landmark' => $row['landmark'] ?: null,
                    'capabilities' => $row['capabilities'], 'does_not_handle' => $row['does_not_handle'],
                    'payment' => $this->list($row['payment']),
                    'open_24h' => (bool) $row['open_24h'],
                    'opens_at' => $row['opens_at'] ?: null, 'closes_at' => $row['closes_at'] ?: null,
                    'verified_on' => $row['verified_on'] ?: null,
                ]);

                $areaIds = [];
                foreach ($this->list($row['covers']) as $name) {
                    $areaIds[] = Area::where('county', $row['county'])->where('name', $name)->value('id')
                        ?? throw new RuntimeException("Row {$line}: unknown area [{$name}] in {$row['county']}. Import areas first.");
                }
                $provider->coverageAreas()->sync($areaIds);

                $imported[$line] = [$provider, $row['overflow_code']];
            }

            // Second pass, so a provider may point to one listed further down.
            foreach ($imported as $line => [$provider, $code]) {
                $overflow = $code ? Provider::where('code', $code)->first() : null;

                if ($code && (! $overflow || $overflow->is($provider))) {
                    throw new RuntimeException("Row {$line}: bad overflow_code [{$code}].");
                }

                $provider->update(['overflow_provider_id' => $overflow?->id]);
            }

            return count($rows);
        });
    }

    private function transaction(callable $work): int
    {
        return DB::connection(config('tenancy.database.central_connection'))->transaction($work);
    }

    /** @return array<int, array<string, string>> keyed by line number in the file */
    private function read(string $path, array $columns): array
    {
        $handle = is_file($path) ? fopen($path, 'r') : false;

        if (! $handle) {
            throw new RuntimeException("Cannot read [{$path}].");
        }

        $header = fgetcsv($handle, escape: '') ?: [];
        $header = array_map(fn ($h) => trim(str_replace("\u{FEFF}", '', (string) $h)), $header);

        if ($missing = array_diff($columns, $header)) {
            throw new RuntimeException('Missing columns: '.implode(', ', $missing));
        }

        $rows = [];
        for ($line = 2; ($values = fgetcsv($handle, escape: '')) !== false; $line++) {
            if ($values === [null]) {
                continue;
            }

            if (count($values) !== count($header)) {
                throw new RuntimeException("Row {$line}: expected ".count($header).' values, got '.count($values).'.');
            }

            $rows[$line] = array_combine($header, array_map('trim', $values));
        }

        fclose($handle);

        return $rows;
    }

    private function list(string $value): array
    {
        return array_values(array_filter(array_map('trim', explode('|', $value)), 'strlen'));
    }

    private function validate(array $row, array $rules, int $line): void
    {
        $validator = Validator::make($row, $rules);

        if ($validator->fails()) {
            throw new RuntimeException("Row {$line}: ".$validator->errors()->first());
        }
    }
}
