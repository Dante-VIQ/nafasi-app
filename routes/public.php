<?php

use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\FindController;
use App\Http\Controllers\SmsController;
use App\Http\Controllers\UssdController;
use Illuminate\Support\Facades\Route;

Route::get('/', [FindController::class, 'home'])->name('home');
Route::get('/offline', [FindController::class, 'offline'])->name('offline');
Route::get('/service/{service}', [FindController::class, 'service'])->whereIn('service', ['health', 'fire', 'security'])->name('service');
Route::get('/need/{need}', [FindController::class, 'where'])->name('need');
Route::get('/need/{need}/area/{area}', [FindController::class, 'inArea'])->whereNumber('area')->name('results.area');
// POST so that a person's coordinates never appear in an address or access log.
Route::post('/need/{need}/near', [FindController::class, 'near'])->name('results.near');
Route::post('/sms/in/{secret}', [SmsController::class, 'receive'])->middleware('throttle:300,1');
Route::post('/ussd/{secret}', [UssdController::class, 'receive'])->middleware('throttle:600,1');
Route::post('/feedback', [FeedbackController::class, 'store'])->middleware('throttle:60,1')->name('feedback');
Route::get('/poster', [FindController::class, 'poster'])->name('poster');
