<?php

namespace App\Nafasi\Sms;

interface Sender
{
    /** True only if the message was accepted for delivery. Never throws: a failed text must not break an emergency request. */
    public function send(string $to, string $message): bool;
}
