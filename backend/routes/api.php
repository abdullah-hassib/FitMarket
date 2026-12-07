<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\FinanceController;
use App\Http\Controllers\Api\MembershipController;
use App\Http\Controllers\Api\MembershipBillingController;
use App\Http\Controllers\Api\ShopController;
use App\Http\Controllers\Api\AdminUserController;

Route::get('shop/products', [ShopController::class, 'products']);
Route::middleware('auth:sanctum')->prefix('shop')->group(function (): void {
  Route::post('products', [ShopController::class, 'saveProduct']);
  Route::put('products/{id}', [ShopController::class, 'saveProduct'])->whereNumber('id');
  Route::delete('products/{id}', [ShopController::class, 'deleteProduct'])->whereNumber('id');
  Route::get('orders', [ShopController::class, 'orders']);
  Route::get('orders/{id}', [ShopController::class, 'showOrder'])->whereNumber('id');
  Route::post('orders', [ShopController::class, 'checkout']);
});

Route::middleware('auth:sanctum')->group(function (): void {
  Route::get('invoices', [MembershipBillingController::class, 'index']);
  Route::post('invoices', [MembershipBillingController::class, 'store']);
  Route::get('invoices/{id}', [MembershipBillingController::class, 'show'])->whereUuid('id');
  Route::post('invoices/{id}/pay', [MembershipBillingController::class, 'pay'])->whereUuid('id');
  Route::post('invoices/{id}/refund', [MembershipBillingController::class, 'refund'])->whereUuid('id');
  Route::get('payments', [MembershipBillingController::class, 'payments']);
  Route::get('refunds', [MembershipBillingController::class, 'refunds']);
});

Route::get('membership-plans', [MembershipController::class, 'plans']);
Route::middleware('auth:sanctum')->prefix('memberships')->group(function (): void {
  Route::get('/', [MembershipController::class, 'index']);
  Route::post('/', [MembershipController::class, 'store']);
  Route::get('/{id}', [MembershipController::class, 'show'])->whereUuid('id');
  Route::post('/{id}/cancel', [MembershipController::class, 'cancel'])->whereUuid('id');
});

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

 // Administrative account management. Controller checks administrator role too.
Route::middleware('auth:sanctum')->prefix('admin/users')->group(function (): void {
  Route::get('/', [AdminUserController::class, 'index']);
  Route::patch('/{user}/role', [AdminUserController::class, 'updateRole'])->whereNumber('user');
  Route::delete('/{user}', [AdminUserController::class, 'destroy'])->whereNumber('user');
});
