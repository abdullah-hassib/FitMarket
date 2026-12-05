<?php

use App\Http\Controllers\Api\SessionController;
use Illuminate\Support\Facades\Route;

// The web middleware starts the session and requires CSRF on writes, even without an Origin header.
Route::prefix('api')->group(function (): void {
    Route::post('register', [SessionController::class, 'register'])->middleware('throttle:registration');
    Route::post('session', [SessionController::class, 'login'])->middleware('throttle:login');
    Route::get('session', [SessionController::class, 'show']);
    Route::delete('session', [SessionController::class, 'destroy']);
});
