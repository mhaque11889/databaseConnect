<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\TokenController;

Route::get('/', function () {
    return view('api-home');
});

Route::get('/api-docs', function () {
    $docPath = base_path('API_DOCUMENTATION.md');
    $content = file_get_contents($docPath);
    return view('api-docs', ['content' => $content]);
});

// Google OAuth routes (outside admin prefix to match redirect URI)
Route::get('/auth/google', [AuthController::class, 'redirectToGoogle'])->name('auth.google');
Route::get('/auth/google/callback', [AuthController::class, 'handleGoogleCallback'])->name('auth.google.callback');

// Admin authentication routes
Route::prefix('admin')->name('admin.')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Protected admin routes
    Route::middleware('admin.auth')->group(function () {
        Route::get('/tokens', [TokenController::class, 'index'])->name('tokens.index');
        Route::get('/tokens/create', [TokenController::class, 'create'])->name('tokens.create');
        Route::post('/tokens', [TokenController::class, 'store'])->name('tokens.store');
        Route::get('/tokens/{token}', [TokenController::class, 'show'])->name('tokens.show');
        Route::post('/tokens/{token}/revoke', [TokenController::class, 'revoke'])->name('tokens.revoke');
        Route::post('/tokens/{token}/activate', [TokenController::class, 'activate'])->name('tokens.activate');
        Route::delete('/tokens/{token}', [TokenController::class, 'destroy'])->name('tokens.destroy');
        Route::get('/tokens/{token}/stats', [TokenController::class, 'stats'])->name('tokens.stats');
    });
});
