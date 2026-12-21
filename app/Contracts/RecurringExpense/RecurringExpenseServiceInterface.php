<?php

namespace App\Contracts\RecurringExpense;

use App\Models\RecurringExpenseTemplate;
use App\Models\ScheduledExpense;
use Illuminate\Database\Eloquent\Collection;

interface RecurringExpenseServiceInterface
{
    public function listTemplates(int $userId): Collection;

    public function createTemplate(int $userId, array $data): RecurringExpenseTemplate;

    public function updateTemplate(int $userId, int $templateId, array $data): RecurringExpenseTemplate;

    public function deleteTemplate(int $userId, int $templateId): void;

    public function listScheduled(int $userId, ?int $periodId = null): Collection;

    public function generateForPeriod(int $userId, ?int $periodId = null): int;

    public function payScheduled(int $userId, int $scheduledId, array $data): ScheduledExpense;

    public function cancelScheduled(int $userId, int $scheduledId): ScheduledExpense;
}
