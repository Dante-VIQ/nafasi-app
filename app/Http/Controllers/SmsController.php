<?php

namespace App\Http\Controllers;

use App\Nafasi\Alerts;
use App\Nafasi\SmsStatus;
use Illuminate\Http\Request;

class SmsController
{
    /** Africa's Talking posts incoming messages here. The secret in the address is the only credential it can send. */
    public function receive(Request $request, SmsStatus $sms, string $secret)
    {
        $expected = (string) config('nafasi.sms.secret');

        // Switched off unless a long secret is configured.
        abort_unless(strlen($expected) >= 24 && hash_equals($expected, $secret), 404);

        $from = (string) $request->input('from');
        $text = (string) $request->input('text');

        // "YES ABC123" answers an alert; a plain "1", "2" or "3" is a status update. The code tells them apart.
        if (preg_match('/^\s*(yes|y|no|n|false)\s+([A-Za-z0-9]{6})\b/i', $text, $m)) {
            rescue(fn () => app(Alerts::class)->respond($from, $m[1], $m[2]));
        } else {
            $sms->handle($from, $text);
        }

        return response('', 200); // always the same answer, so numbers cannot be probed
    }
}
