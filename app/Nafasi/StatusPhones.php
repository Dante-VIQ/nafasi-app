<?php

namespace App\Nafasi;

use App\Nafasi\Models\StatusSender;
use Illuminate\Validation\ValidationException;

class StatusPhones
{
    /** Turns "0712 345678, 0722 000111" into normalised numbers, or fails with a message the form can show. */
    public static function parse(?string $text, ?int $providerId): array
    {
        $phones = [];

        foreach (preg_split('/[|,;\n]/', (string) $text) as $raw) {
            if (trim($raw) === '') {
                continue;
            }
            $phones[] = PhoneNumber::normalize($raw) ?? throw ValidationException::withMessages(['status_phones' => "“{$raw}” is not a Kenyan mobile number."]);
        }

        $phones = array_values(array_unique($phones));

        if (count($phones) > 10) {
            throw ValidationException::withMessages(['status_phones' => 'At most 10 phones.']);
        }

        if ($taken = StatusSender::whereIn('phone', $phones)->where('provider_id', '!=', $providerId ?? 0)->value('phone')) {
            throw ValidationException::withMessages(['status_phones' => "{$taken} already belongs to another provider."]);
        }

        return $phones;
    }
}
