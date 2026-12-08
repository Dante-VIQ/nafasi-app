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

        if (config('app.debug')) {
            $problems[] = 'APP_DEBUG is on: errors would show internals to the public';
        }

        if (! str_starts_with((string) config('app.url'), 'https://')) {
            $problems[] = 'APP_URL is not https: location sharing and secure sign-in need it';
        }

        if (! config('session.secure')) {
            $problems[] = 'SESSION_SECURE_COOKIE is not true';
        }

        if (config('nafasi.alerts.enabled')) {
            if (config('nafasi.sms.driver') !== 'africastalking' || ! config('nafasi.sms.api_key') || ! config('nafasi.sms.username')) {
                $problems[] = 'NAFASI_ALERTS is on but Africa\'s Talking is not set up (NAFASI_SMS_DRIVER, AT_USERNAME, AT_API_KEY): alerts would not reach stations';
            }
            if (! config('nafasi.sms.secret') || strlen((string) config('nafasi.sms.secret')) < 24) {
                $problems[] = 'NAFASI_SMS_SECRET is not set: stations\' YES/NO replies cannot reach Nafasi';
            }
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
