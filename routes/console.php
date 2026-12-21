<?php

use App\Jobs\RecurringExpense\GenerateRecurringExpensesJob;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Schedule::job(new GenerateRecurringExpensesJob())->dailyAt('00:05');
