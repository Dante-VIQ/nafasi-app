<?php

namespace App\Nafasi;

use InvalidArgumentException;

class NeedCatalogue
{
    private const DEFAULTS = [
        'lines' => [], 'also_show' => [], 'fallback_line' => null,
        'nearest_first' => true, 'coverage_first' => false,
    ];

    public function all(): array
    {
        return array_map(fn (array $need) => $need + self::DEFAULTS, config('nafasi.needs'));
    }

    public function get(string $key): array
    {
        return $this->all()[$key] ?? throw new InvalidArgumentException("Unknown need [{$key}].");
    }

    /**
     * The phone lines to show for a need. Works with no location and no
     * providers, so a screen can always put a number in front of someone.
     *
     * @return list<array{label: string, number: string, when: string, verified: bool}>
     */
    public function lines(string $key, ?string $county = null, bool $nothingMatched = false): array
    {
        $need = $this->get($key);
        $wanted = $need['lines'];
        $lines = $this->resolve($wanted, $county);

        if ($nothingMatched && $lines === [] && $need['fallback_line']) {
            $lines = $this->resolve([$need['fallback_line'] => 'if_danger'], $county);
        }

        // "Always" lines lead.
        usort($lines, fn ($a, $b) => ($a['when'] !== 'always') <=> ($b['when'] !== 'always'));

        return $lines;
    }

    private function resolve(array $wanted, ?string $county): array
    {
        $lines = [];

        foreach ($wanted as $id => $when) {
            $line = config('nafasi.lines')[$id];

            if (isset($line['by_county'])) {
                $local = collect($line['by_county'])
                    ->first(fn ($entry, $name) => strcasecmp($name, trim((string) $county)) === 0);
                $line = $local
                    ? $local + ['label' => $line['label'], 'sw' => $line['sw']]
                    : config('nafasi.lines')[$line['fallback']];
            }

            if (empty($line['number'])) {
                continue; // never show a line we have no number for
            }

            $lines[$line['number']] ??= [
                'label' => app()->getLocale() === 'sw' ? $line['sw'] : $line['label'],
                'number' => (string) $line['number'],
                'when' => $when,
                'verified' => ! empty($line['verified_on']),
            ];
        }

        return array_values($lines);
    }
}
