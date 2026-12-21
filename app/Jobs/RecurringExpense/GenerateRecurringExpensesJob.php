<?php

namespace App\Jobs\RecurringExpense;

use App\Contracts\RecurringExpense\RecurringExpenseServiceInterface;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class GenerateRecurringExpensesJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function handle(RecurringExpenseServiceInterface $recurringService): void
    {
        User::query()->select('id')->chunkById(100, function ($users) use ($recurringService): void {
            foreach ($users as $user) {
                $recurringService->generateForPeriod($user->id);
            }
        });
    }
}
