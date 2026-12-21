<?php

namespace App\Contracts\RecurringExpense;

use App\Models\RecurringExpenseTemplate;
use App\Models\ScheduledExpense;
use Illuminate\Database\Eloquent\Collection;

interface RecurringExpenseRepositoryInterface
{
    public function listTemplatesForUser(int $userId): Collection;

    public function findTemplateForUser(int $userId, int $templateId): ?RecurringExpenseTemplate;

    public function createTemplate(array $data): RecurringExpenseTemplate;

    public function updateTemplate(RecurringExpenseTemplate $template, array $data): RecurringExpenseTemplate;

    public function deleteTemplate(RecurringExpenseTemplate $template): void;

    public function listScheduledForPeriod(int $userId, int $periodId): Collection;

    public function findScheduledForUser(int $userId, int $scheduledId): ?ScheduledExpense;

    public function scheduledExists(int $templateId, int $periodId, string $dueDate): bool;

    public function createScheduled(array $data): ScheduledExpense;

    public function updateScheduled(ScheduledExpense $scheduled, array $data): ScheduledExpense;
}
