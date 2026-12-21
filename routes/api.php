<?php

use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\Budget\BudgetController;
use App\Http\Controllers\Api\Calendar\CalendarController;
use App\Http\Controllers\Api\Dashboard\DashboardController;
use App\Http\Controllers\Api\FinancialAccount\FinancialAccountController;
use App\Http\Controllers\Api\FinancialPeriod\FinancialPeriodController;
use App\Http\Controllers\Api\FinancialProfile\FinancialProfileController;
use App\Http\Controllers\Api\Import\ImportController;
use App\Http\Controllers\Api\Import\WalletConnectionController;
use App\Http\Controllers\Api\RecurringExpense\RecurringExpenseController;
use App\Http\Controllers\Api\Transaction\TransactionController;
use App\Http\Controllers\Api\Wishlist\WishlistController;
use Illuminate\Support\Facades\Route;

// Public Auth Routes (strict rate limiting against brute-force)
Route::middleware('throttle:auth')->group(function (): void {
    Route::post('/register', [AuthController::class, 'register']);
    Route::post('/login', [AuthController::class, 'login']);
});

// Protected API Routes
Route::middleware(['auth:sanctum', 'throttle:api'])->group(function (): void {
    // Auth & User
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'me']);

    // Financial Profile
    Route::get('/financial-profile', [FinancialProfileController::class, 'show']);
    Route::patch('/financial-profile', [FinancialProfileController::class, 'update']);

    // Financial Periods
    Route::get('/financial-periods', [FinancialPeriodController::class, 'index']);
    Route::get('/financial-periods/active', [FinancialPeriodController::class, 'active']);
    Route::post('/financial-periods', [FinancialPeriodController::class, 'store']);
    Route::get('/financial-periods/{id}', [FinancialPeriodController::class, 'show'])->whereNumber('id');
    Route::post('/financial-periods/{id}/close', [FinancialPeriodController::class, 'close'])->whereNumber('id');

    // Financial Accounts
    Route::get('/accounts', [FinancialAccountController::class, 'index']);
    Route::post('/accounts', [FinancialAccountController::class, 'store']);
    Route::get('/accounts/{id}', [FinancialAccountController::class, 'show'])->whereNumber('id');
    Route::patch('/accounts/{id}', [FinancialAccountController::class, 'update'])->whereNumber('id');
    Route::delete('/accounts/{id}', [FinancialAccountController::class, 'destroy'])->whereNumber('id');

    // Budget Categories, Allocations & Simulator
    Route::get('/budget-categories', [BudgetController::class, 'categories']);
    Route::post('/budget-categories', [BudgetController::class, 'storeCategory']);
    Route::get('/budget-allocations', [BudgetController::class, 'index']);
    Route::post('/budget-allocations', [BudgetController::class, 'store']);
    Route::patch('/budget-allocations/{id}', [BudgetController::class, 'update'])->whereNumber('id');
    Route::delete('/budget-allocations/{id}', [BudgetController::class, 'destroy'])->whereNumber('id');
    Route::post('/budget-simulator/simulate', [BudgetController::class, 'simulate']);
    Route::post('/budget-simulator/apply', [BudgetController::class, 'applySimulation']);

    // Transactions (Income, Expense, Transfer, Refund)
    Route::get('/transactions', [TransactionController::class, 'index']);
    Route::post('/transactions', [TransactionController::class, 'store']);
    Route::get('/transactions/{id}', [TransactionController::class, 'show'])->whereNumber('id');
    Route::patch('/transactions/{id}', [TransactionController::class, 'update'])->whereNumber('id');
    Route::delete('/transactions/{id}', [TransactionController::class, 'destroy'])->whereNumber('id');

    // Recurring Expenses & Scheduled Bills
    Route::get('/recurring-expenses', [RecurringExpenseController::class, 'index']);
    Route::post('/recurring-expenses', [RecurringExpenseController::class, 'store']);
    Route::patch('/recurring-expenses/{id}', [RecurringExpenseController::class, 'update'])->whereNumber('id');
    Route::delete('/recurring-expenses/{id}', [RecurringExpenseController::class, 'destroy'])->whereNumber('id');
    Route::get('/scheduled-expenses', [RecurringExpenseController::class, 'scheduled']);
    Route::post('/scheduled-expenses/generate', [RecurringExpenseController::class, 'generate']);
    Route::post('/scheduled-expenses/{scheduledId}/pay', [RecurringExpenseController::class, 'pay'])->whereNumber('scheduledId');
    Route::post('/scheduled-expenses/{scheduledId}/cancel', [RecurringExpenseController::class, 'cancel'])->whereNumber('scheduledId');

    // Wishlists & Contributions
    Route::get('/wishlists', [WishlistController::class, 'index']);
    Route::post('/wishlists', [WishlistController::class, 'store']);
    Route::get('/wishlists/{id}', [WishlistController::class, 'show'])->whereNumber('id');
    Route::patch('/wishlists/{id}', [WishlistController::class, 'update'])->whereNumber('id');
    Route::delete('/wishlists/{id}', [WishlistController::class, 'destroy'])->whereNumber('id');
    Route::post('/wishlists/{id}/contributions', [WishlistController::class, 'contribute'])->whereNumber('id');

    // Dashboard & Calendar
    Route::get('/dashboard', [DashboardController::class, 'index']);
    Route::get('/calendar', [CalendarController::class, 'index']);

    // CSV Import & Mock Wallet Sync (rate-limited)
    Route::middleware('throttle:import')->group(function (): void {
        Route::post('/imports/csv/preview', [ImportController::class, 'preview']);
        Route::post('/imports/csv', [ImportController::class, 'uploadCsv']);
        Route::post('/wallet-connections', [WalletConnectionController::class, 'connect']);
        Route::post('/wallet-connections/{id}/sync', [WalletConnectionController::class, 'sync'])->whereNumber('id');
    });
    Route::get('/imports/{id}', [ImportController::class, 'show'])->whereNumber('id');
    Route::get('/wallet-connections', [WalletConnectionController::class, 'index']);
    Route::post('/wallet-connections/{id}/disconnect', [WalletConnectionController::class, 'disconnect'])->whereNumber('id');
});
