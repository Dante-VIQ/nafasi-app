<?php

namespace App\Console\Commands;

use App\Nafasi\Models\Provider;
use Illuminate\Console\Command;

class NafasiCheckRelease extends Command
{
    protected $signature = 'nafasi:check-release';

    protected $description = 'List everything that must be verified before public release';

    public function handle(): int
    {
        $problems = [];

        foreach (config('nafasi.lines') as $id => $line) {
            foreach ($line['by_county'] ?? [null => $line] as $county => $entry) {
                $name = trim("{$id} {$county}");

                if (empty($entry['number'])) {
                    $problems[] = "Line {$name}: no number yet";
                } elseif (empty($entry['verified_on'])) {
                    $problems[] = "Line {$name} ({$entry['number']}): not verified by calling";
                }
            }
        }

        if (! config('nafasi.sw_reviewed')) {
            $problems[] = 'Kiswahili wording: not reviewed by a native speaker';
        }

        if ($demo = Provider::where('name', 'like', 'DEMO%')->count()) {
            $problems[] = "{$demo} demo provider(s) still loaded";
        }

        if (! Provider::where('is_active', true)->whereNotNull('verified_on')->exists()) {
            $problems[] = 'No verified provider loaded';
        }

        foreach ($problems as $problem) {
            $this->line("- {$problem}");
        }

        if ($problems) {
            $this->error(count($problems).' item(s) block release.');

            return self::FAILURE;
        }

        $this->info('Ready for release checks passed.');

        return self::SUCCESS;
    }
}
