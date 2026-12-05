<?php

use App\Nafasi\Models\StatusUpdate;
use Illuminate\Support\Facades\Schedule;

Schedule::command('model:prune', ['--model' => [StatusUpdate::class]])->daily();
