<?php

namespace Tests\Feature\Nafasi;

use App\Nafasi\Sms\Sender;

/** Collects texts instead of sending them. */
class ArraySender implements Sender
{
    public array $sent = [];

    public bool $works = true;

    public function send(string $to, string $message): bool
    {
        $this->sent[] = ['to' => $to, 'message' => $message];

        return $this->works;
    }

    public function to(string $phone): array
    {
        return array_values(array_filter($this->sent, fn ($m) => $m['to'] === $phone));
    }
}
