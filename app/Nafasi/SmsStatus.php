<?php

namespace App\Nafasi;

use App\Nafasi\Models\StatusSender;
use App\Nafasi\Models\StatusUpdate;
use Illuminate\Support\Facades\RateLimiter;

/** Turns "1", "2" or "3" from a registered phone into a status update. Anyone else is ignored. */
class SmsStatus
{
    private const WORDS = [
        '1' => StatusUpdate::AVAILABLE, 'yes' => StatusUpdate::AVAILABLE, 'available' => StatusUpdate::AVAILABLE, 'ndio' => StatusUpdate::AVAILABLE,
        '2' => StatusUpdate::BUSY, 'busy' => StatusUpdate::BUSY,
        '3' => StatusUpdate::CANNOT_RECEIVE, 'no' => StatusUpdate::CANNOT_RECEIVE, 'full' => StatusUpdate::CANNOT_RECEIVE, 'cannot' => StatusUpdate::CANNOT_RECEIVE, 'hapana' => StatusUpdate::CANNOT_RECEIVE,
    ];

    public function handle(string $from, string $text): ?string
    {
        $phone = PhoneNumber::normalize($from);
        $status = self::WORDS[strtolower(trim(strtok(trim($text), " \t\n.,!")))] ?? null;
        $sender = $phone ? StatusSender::where('phone', $phone)->first() : null;

        if (! $sender || ! $status || ! RateLimiter::attempt('sms:'.$phone, 30, fn () => true, 3600)) {
            return null;
        }

        $sender->provider_id && StatusUpdate::create(['provider_id' => $sender->provider_id, 'status' => $status, 'reported_at' => now()]);

        return $status;
    }
}
