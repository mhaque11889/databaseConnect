<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\QueryController;
use App\Http\Controllers\Api\ConnectionController;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application.
|
*/

// Protected API endpoints (require authentication)
Route::middleware(['api.token', 'throttle:api'])->group(function () {
    // Query execution endpoint
    Route::post('/query/execute', [QueryController::class, 'execute'])
        ->name('api.query.execute');

    // Connection testing endpoints
    Route::post('/connection/test', [ConnectionController::class, 'test'])
        ->name('api.connection.test');

    Route::post('/connection/validate', [ConnectionController::class, 'validate'])
        ->name('api.connection.validate');
});

// Health check endpoint
Route::get('/health', function () {
    return response()->json([
        'status' => 'success',
        'message' => 'Database API is running',
        'timestamp' => now()->toIso8601String(),
    ]);
})->name('api.health');
