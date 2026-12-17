<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\IssueController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    // Public (rate-limited to slow down password guessing)
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

    // Logged-in users only
    Route::middleware('auth:sanctum')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::post('/logout', [AuthController::class, 'logout']);

        // Issues
        Route::apiResource('issues', IssueController::class);
        Route::patch('/issues/{issue}/status', [IssueController::class, 'updateStatus']);
        Route::patch('/issues/{issue}/assign', [IssueController::class, 'assign'])->middleware('role:admin');
    });
});