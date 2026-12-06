<?php

namespace App\Nafasi;

use App\Nafasi\Models\Area;
use App\Nafasi\Models\Provider;
use App\Nafasi\Models\StatusSender;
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
                    'latitude' => ['bail', 'required', Coordinate::latitude()],
                    'longitude' => ['bail', 'required', Coordinate::longitude()],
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

                $this->validate($row, ProviderRules::rules(), $line);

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

                $phones = [];
                foreach ($this->list($row['status_phones'] ?? '') as $raw) {
                    $phones[] = PhoneNumber::normalize($raw) ?? throw new RuntimeException("Row {$line}: bad status phone [{$raw}].");
                }
                $taken = StatusSender::whereIn('phone', $phones)->where('provider_id', '!=', $provider->id)->value('phone');
                if ($taken) {
                    throw new RuntimeException("Row {$line}: status phone {$taken} already belongs to another provider.");
                }
                if (isset($row['status_phones'])) {
                    StatusSender::where('provider_id', $provider->id)->delete();
                    foreach (array_unique($phones) as $phone) {
                        StatusSender::create(['provider_id' => $provider->id, 'phone' => $phone]);
                    }
                }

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
        return DB::transaction($work);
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
