<?php

use App\Http\Controllers\FeedbackController;
use App\Http\Controllers\FindController;
use App\Http\Controllers\CrewController;
use App\Http\Controllers\HelpController;
use App\Http\Controllers\PublicMissingController as MissingController;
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
Route::get('/missing', [MissingController::class, 'index'])->middleware('throttle:120,1')->name('missing.public');
Route::get('/missing/{ref}', [MissingController::class, 'show'])->where('ref', '[A-Za-z0-9]{6}')->middleware('throttle:120,1')->name('missing.public.show');
Route::get('/missing/{ref}/photo/{which}', [MissingController::class, 'photo'])->where(['ref' => '[A-Za-z0-9]{6}', 'which' => 'child|person'])->middleware('throttle:240,1')->name('missing.photo');
Route::post('/missing/{ref}/sighting', [MissingController::class, 'sighting'])->where('ref', '[A-Za-z0-9]{6}')->middleware('throttle:10,1')->name('missing.sighting');
Route::get('/crew/{token}', [CrewController::class, 'show'])->where('token', '[a-z0-9]{24}')->middleware('throttle:120,1')->name('crew.show');
Route::post('/crew/{token}/step', [CrewController::class, 'step'])->where('token', '[a-z0-9]{24}')->middleware('throttle:30,1')->name('crew.step');
Route::post('/crew/{token}/free', [CrewController::class, 'free'])->where('token', '[a-z0-9]{24}')->middleware('throttle:30,1')->name('crew.free');
Route::post('/help/start', [HelpController::class, 'start'])->middleware('throttle:30,1')->name('help.start');
Route::post('/help', [HelpController::class, 'store'])->middleware('throttle:10,1')->name('help.store');
Route::get('/help/{ref}/{token}', [HelpController::class, 'show'])->where(['ref' => '[A-Za-z0-9]{6}', 'token' => '[a-z0-9]{12}'])->name('help.show');
