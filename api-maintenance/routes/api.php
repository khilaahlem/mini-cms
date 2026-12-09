<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EquipmentController;
use App\Http\Controllers\Api\InterventionController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login'])->name('api.login');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('api.logout');
    Route::apiResource('interventions', InterventionController::class)->only(['store', 'update', 'destroy']);
});

Route::apiResource('interventions', InterventionController::class)->only(['index', 'show']);
Route::apiResource('equipment', EquipmentController::class)->only(['index', 'show']);
