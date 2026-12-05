<?php

<<<<<<< HEAD
use App\Nafasi\Models\StatusUpdate;
use Illuminate\Support\Facades\Schedule;

Schedule::command('model:prune', ['--model' => [StatusUpdate::class]])->daily();
=======
use App\Console\Commands\BackupAllTenants;
use App\Console\Commands\CheckCongestionStaleness;
use App\Console\Commands\DestroyExpiredCrisisSessions;
use App\Console\Commands\DetectEarlyWarnings;
use App\Console\Commands\EnforceSubscriptions;
use App\Console\Commands\GenerateSurgeAlerts;
use App\Console\Commands\LearnFromInteractions;
use App\Console\Commands\LearnFromOutcomes;
use App\Console\Commands\PredictDemand;
use App\Console\Commands\TrainMlModel;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;
use App\Console\Commands\PurgeExpiredSessions;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::command(LearnFromOutcomes::class)->dailyAt('03:00');
Schedule::command(CheckCongestionStaleness::class)->everyThirtyMinutes();
Schedule::command(EnforceSubscriptions::class)->dailyAt('02:00');
Schedule::command(TrainMlModel::class)->dailyAt('03:00'); // Train at 3 AM
Schedule::command(LearnFromInteractions::class, ['--days=7'])->dailyAt('03:00');
Schedule::command(PredictDemand::class)->dailyAt('06:00');
Schedule::command(DestroyExpiredCrisisSessions::class)->everyFifteenMinutes();
Schedule::command(GenerateSurgeAlerts::class)->dailyAt('06:00');
Schedule::command(DetectEarlyWarnings::class)->everyThirtyMinutes();
Schedule::command(BackupAllTenants::class)->dailyAt('01:00');
Schedule::command(PurgeExpiredSessions::class)->everyFifteenMinutes();
>>>>>>> 3a2566b (nafasi phase 1 fix)
