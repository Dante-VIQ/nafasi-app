<?php

namespace App\Http\Controllers;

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

        $sms->handle((string) $request->input('from'), (string) $request->input('text'));

        return response('', 200); // always the same answer, so numbers cannot be probed
    }
}
