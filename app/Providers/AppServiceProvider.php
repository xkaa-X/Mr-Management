<?php

namespace App\Providers;

use App\Contracts\Auth\AuthServiceInterface;
use App\Contracts\Budget\BudgetAllocationRepositoryInterface;
use App\Contracts\Budget\BudgetCategoryRepositoryInterface;
use App\Contracts\Budget\BudgetServiceInterface;
use App\Contracts\Calendar\CalendarServiceInterface;
use App\Contracts\Dashboard\DashboardServiceInterface;
use App\Contracts\FinancialAccount\FinancialAccountRepositoryInterface;
use App\Contracts\FinancialAccount\FinancialAccountServiceInterface;
use App\Contracts\FinancialPeriod\FinancialPeriodRepositoryInterface;
use App\Contracts\FinancialPeriod\FinancialPeriodServiceInterface;
use App\Contracts\FinancialProfile\FinancialProfileRepositoryInterface;
use App\Contracts\FinancialProfile\FinancialProfileServiceInterface;
use App\Contracts\Import\CsvImportServiceInterface;
use App\Contracts\Import\ImportBatchRepositoryInterface;
use App\Contracts\Import\MockWalletServiceInterface;
use App\Contracts\RecurringExpense\RecurringExpenseRepositoryInterface;
use App\Contracts\RecurringExpense\RecurringExpenseServiceInterface;
use App\Contracts\Transaction\TransactionRepositoryInterface;
use App\Contracts\Transaction\TransactionServiceInterface;
use App\Contracts\Wishlist\WishlistRepositoryInterface;
use App\Contracts\Wishlist\WishlistServiceInterface;
use App\Repositories\Budget\BudgetAllocationRepository;
use App\Repositories\Budget\BudgetCategoryRepository;
use App\Repositories\FinancialAccount\FinancialAccountRepository;
use App\Repositories\FinancialPeriod\FinancialPeriodRepository;
use App\Repositories\FinancialProfile\FinancialProfileRepository;
use App\Repositories\Import\ImportBatchRepository;
use App\Repositories\RecurringExpense\RecurringExpenseRepository;
use App\Repositories\Transaction\TransactionRepository;
use App\Repositories\Wishlist\WishlistRepository;
use App\Services\Auth\AuthService;
use App\Services\Budget\BudgetService;
use App\Services\Calendar\CalendarService;
use App\Services\Dashboard\DashboardService;
use App\Services\FinancialAccount\FinancialAccountService;
use App\Services\FinancialPeriod\FinancialPeriodService;
use App\Services\FinancialProfile\FinancialProfileService;
use App\Services\Import\CsvImportService;
use App\Services\Import\MockWalletService;
use App\Services\RecurringExpense\RecurringExpenseService;
use App\Services\Transaction\TransactionService;
use App\Services\Wishlist\WishlistService;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Repositories
        $this->app->bind(FinancialProfileRepositoryInterface::class, FinancialProfileRepository::class);
        $this->app->bind(FinancialPeriodRepositoryInterface::class, FinancialPeriodRepository::class);
        $this->app->bind(FinancialAccountRepositoryInterface::class, FinancialAccountRepository::class);
        $this->app->bind(BudgetCategoryRepositoryInterface::class, BudgetCategoryRepository::class);
        $this->app->bind(BudgetAllocationRepositoryInterface::class, BudgetAllocationRepository::class);
        $this->app->bind(TransactionRepositoryInterface::class, TransactionRepository::class);
        $this->app->bind(RecurringExpenseRepositoryInterface::class, RecurringExpenseRepository::class);
        $this->app->bind(WishlistRepositoryInterface::class, WishlistRepository::class);
        $this->app->bind(ImportBatchRepositoryInterface::class, ImportBatchRepository::class);

        // Services
        $this->app->bind(AuthServiceInterface::class, AuthService::class);
        $this->app->bind(FinancialProfileServiceInterface::class, FinancialProfileService::class);
        $this->app->bind(FinancialPeriodServiceInterface::class, FinancialPeriodService::class);
        $this->app->bind(FinancialAccountServiceInterface::class, FinancialAccountService::class);
        $this->app->bind(BudgetServiceInterface::class, BudgetService::class);
        $this->app->bind(TransactionServiceInterface::class, TransactionService::class);
        $this->app->bind(RecurringExpenseServiceInterface::class, RecurringExpenseService::class);
        $this->app->bind(WishlistServiceInterface::class, WishlistService::class);
        $this->app->bind(DashboardServiceInterface::class, DashboardService::class);
        $this->app->bind(CalendarServiceInterface::class, CalendarService::class);
        $this->app->bind(CsvImportServiceInterface::class, CsvImportService::class);
        $this->app->bind(MockWalletServiceInterface::class, MockWalletService::class);
    }

    public function boot(): void
    {
        RateLimiter::for('auth', function (Request $request): Limit {
            return Limit::perMinute(10)->by($request->ip() . '|' . strtolower((string) $request->input('email')));
        });

        RateLimiter::for('import', function (Request $request): Limit {
            return Limit::perMinute(10)->by((string) ($request->user()?->id ?: $request->ip()));
        });

        RateLimiter::for('api', function (Request $request): Limit {
            return Limit::perMinute(120)->by((string) ($request->user()?->id ?: $request->ip()));
        });
    }
}
