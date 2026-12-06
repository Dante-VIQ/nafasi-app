<?php

namespace App\Http\Controllers;

use App\Nafasi\Ussd;
use Illuminate\Http\Request;

class UssdController
{
    /** Africa's Talking posts every keypress here. Only the typed text is read; the caller's number is ignored. */
    public function receive(Request $request, Ussd $ussd, string $secret)
    {
        $expected = (string) config('nafasi.ussd.secret');
        abort_unless(strlen($expected) >= 24 && hash_equals($expected, $secret), 404);

        return response($ussd->respond((string) $request->input('text')), 200, ['Content-Type' => 'text/plain; charset=utf-8']);
    }
}
