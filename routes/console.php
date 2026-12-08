<?php

use App\Nafasi\Models\StatusUpdate;
use Illuminate\Support\Facades\Schedule;

Schedule::call(fn () => app(App\Nafasi\Dispatch::class)->clearOldPlaces())->daily();
Schedule::command('model:prune', ['--model' => [StatusUpdate::class, App\Nafasi\Models\Incident::class, App\Nafasi\Models\MissingCase::class]])->daily();

Schedule::call(fn () => app(App\Nafasi\Alerts::class)->escalate())->everyMinute()->when(fn () => App\Nafasi\Alerts::enabled());
Schedule::call(fn () => app(App\Nafasi\Alerts::class)->clearCallbackNumbers())->hourly();
Schedule::call(fn () => app(App\Nafasi\Missing::class)->expireOld())->hourly()->when(fn () => App\Nafasi\Missing::enabled());
