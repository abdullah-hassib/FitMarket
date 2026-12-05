<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FinanceController;
Route::middleware(['auth:sanctum', App\Http\Middleware\FinanceAccess::class])
  ->prefix('finance')
  ->group(function () {
    Route::get('/departments', [FinanceController::class, 'departments']);
    Route::get('/summary', [FinanceController::class, 'summary']);
    Route::get('/entries', [FinanceController::class, 'index']);
    Route::post('/entries', [FinanceController::class, 'store']);
    Route::get('/entries/{entry}', [FinanceController::class, 'show']);
    Route::put('/entries/{entry}', [FinanceController::class, 'update']);
    Route::delete('/entries/{entry}', [FinanceController::class, 'destroy']);
  });

require __DIR__ . '/profiles-payroll.php';
