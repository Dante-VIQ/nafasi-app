<?php

namespace App\Providers;

use App\Nafasi\Sms\AfricasTalkingSender;
use App\Nafasi\Sms\LogSender;
use App\Nafasi\Sms\Sender;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(Sender::class, fn () => config('nafasi.sms.driver') === 'africastalking'
            ? new AfricasTalkingSender((string) config('nafasi.sms.username'), (string) config('nafasi.sms.api_key'), config('nafasi.sms.sender_id') ?: null)
            : new LogSender);
    }

    public function boot(): void
    {
        Password::defaults(fn () => Password::min(12));
    }
}
