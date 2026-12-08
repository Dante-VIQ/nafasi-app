<?php

namespace App\Nafasi\Sms;

use Illuminate\Support\Facades\Http;
use Throwable;

class AfricasTalkingSender implements Sender
{
    public function __construct(private string $username, private string $apiKey, private ?string $from = null) {}

    public function send(string $to, string $message): bool
    {
        $host = $this->username === 'sandbox' ? 'api.sandbox.africastalking.com' : 'api.africastalking.com';

        try {
            $response = Http::asForm()->acceptJson()->timeout(8)->withHeaders(['apiKey' => $this->apiKey])
                ->post("https://{$host}/version1/messaging", array_filter(['username' => $this->username, 'to' => $to, 'message' => $message, 'from' => $this->from]));

            $recipient = $response->json('SMSMessageData.Recipients.0');

            return $response->successful() && is_array($recipient) && (($recipient['statusCode'] ?? null) === 101 || ($recipient['status'] ?? '') === 'Success');
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }
}
