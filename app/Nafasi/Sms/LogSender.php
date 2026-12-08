<?php

namespace App\Nafasi\Sms;

use Illuminate\Support\Facades\Log;

/** For local testing only: writes the text to the log instead of sending it. */
class LogSender implements Sender
{
    public function send(string $to, string $message): bool
    {
        Log::info('SMS (not sent)', ['to' => $to, 'message' => $message]);

        return true;
    }
}
