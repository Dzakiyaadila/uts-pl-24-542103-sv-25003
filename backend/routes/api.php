<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\EndpointCheckController;
use App\Http\Controllers\Api\EndpointController;
use App\Http\Controllers\Api\IncidentController;
use App\Http\Controllers\Api\OrderController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/user', fn (Request $request) => $request->user());

    Route::apiResource('/orders', OrderController::class);

    Route::post('/logout', [AuthController::class, 'logout']);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/endpoints', [
        EndpointController::class, 'index',
    ]);

    Route::post('/endpoints', [
        EndpointController::class, 'store',
    ]);

    Route::get('/endpoints/{id}', [
        EndpointController::class, 'show',
    ])->whereNumber('id');

    Route::patch('/endpoints/{id}', [
        EndpointController::class, 'update',
    ])->whereNumber('id');

    Route::delete('/endpoints/{id}', [
        EndpointController::class, 'destroy',
    ])->whereNumber('id');

    Route::post('/endpoints/{id}/check', [
        EndpointCheckController::class, 'store',
    ])->whereNumber('id');

    Route::get('/endpoints/{id}/checks', [
        EndpointCheckController::class, 'index',
    ])->whereNumber('id');

    // Automatic Incident Tracking
    Route::get('/incidents', [
        IncidentController::class, 'index',
    ]);
});