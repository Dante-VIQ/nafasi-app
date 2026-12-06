<?php
// routes/api.php

use App\Http\Controllers\Api\PartnerHandoffController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\PublicAlertsController;
use App\Http\Controllers\Api\ResponderApiController;
use App\Http\Controllers\Api\RiderApiController;
use App\Http\Controllers\Api\AuthController;

Route::prefix('v1')->group(function () {
    
    // Partner handoff
    Route::post('/partner/find', [PartnerHandoffController::class, 'findPartner']);
    Route::post('/partner/outcome', [PartnerHandoffController::class, 'trackOutcome']);
    Route::get('/partners', [PartnerHandoffController::class, 'listPartners']);
    
});

Route::prefix('v1')->middleware('api.token')->group(function () {
    Route::get('/alerts', [PublicAlertsController::class, 'index']);
    Route::get('/alerts/missing-persons', [PublicAlertsController::class, 'missingPersons']);
});

Route::prefix('v1')->middleware('api.key')->group(function () {
    Route::get('/alerts', [PublicAlertsController::class, 'index']);
    Route::get('/alerts/missing-persons', [PublicAlertsController::class, 'missingPersons']);
});

Route::prefix('v1/responder')->middleware('api.key')->group(function () {
    Route::get('/dispatches', [ResponderApiController::class, 'myDispatches']);
    Route::post('/status', [ResponderApiController::class, 'updateStatus']);
    Route::post('/dispatch/{dispatchId}/arrive', [ResponderApiController::class, 'confirmArrival']);
    Route::post('/dispatch/{dispatchId}/facility', [ResponderApiController::class, 'confirmFacilityArrival']);
});

Route::prefix('v1/rider')->middleware('api.key')->group(function () {
    Route::get('/dispatches', [RiderApiController::class, 'myDispatches']);
    Route::post('/status', [RiderApiController::class, 'updateStatus']);
});


Route::post('/auth/login', [AuthController::class, 'login']);
Route::post('/auth/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');
Route::get('/auth/me', [AuthController::class, 'me'])->middleware('auth:sanctum');