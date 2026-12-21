<?php

namespace App\Repositories\RecurringExpense;

use App\Contracts\RecurringExpense\RecurringExpenseRepositoryInterface;
use App\Models\RecurringExpenseTemplate;
use App\Models\ScheduledExpense;
use Illuminate\Database\Eloquent\Collection;

class RecurringExpenseRepository implements RecurringExpenseRepositoryInterface
{
    public function listTemplatesForUser(int $userId): Collection
    {
        return RecurringExpenseTemplate::query()
            ->with(['budgetCategory', 'financialAccount'])
            ->where('user_id', $userId)
            ->orderBy('due_day')
            ->get();
    }

    public function findTemplateForUser(int $userId, int $templateId): ?RecurringExpenseTemplate
    {
        return RecurringExpenseTemplate::query()
            ->with(['budgetCategory', 'financialAccount'])
            ->where('user_id', $userId)
            ->whereKey($templateId)
            ->first();
    }

    public function createTemplate(array $data): RecurringExpenseTemplate
    {
        return RecurringExpenseTemplate::create($data)->load(['budgetCategory', 'financialAccount']);
    }

    public function updateTemplate(RecurringExpenseTemplate $template, array $data): RecurringExpenseTemplate
    {
        $template->update($data);

        return $template->fresh(['budgetCategory', 'financialAccount']);
    }

    public function deleteTemplate(RecurringExpenseTemplate $template): void
    {
        $template->delete();
    }

    public function listScheduledForPeriod(int $userId, int $periodId): Collection
    {
        return ScheduledExpense::query()
            ->with(['recurringTemplate.budgetCategory', 'recurringTemplate.financialAccount', 'transaction'])
            ->where('user_id', $userId)
            ->where('financial_period_id', $periodId)
            ->orderBy('due_date')
            ->get();
    }

    public function findScheduledForUser(int $userId, int $scheduledId): ?ScheduledExpense
    {
        return ScheduledExpense::query()
            ->with(['recurringTemplate.budgetCategory', 'recurringTemplate.financialAccount', 'transaction'])
            ->where('user_id', $userId)
            ->whereKey($scheduledId)
            ->first();
    }

    public function scheduledExists(int $templateId, int $periodId, string $dueDate): bool
    {
        return ScheduledExpense::query()
            ->where('recurring_template_id', $templateId)
            ->where('financial_period_id', $periodId)
            ->whereDate('due_date', $dueDate)
            ->exists();
    }

    public function createScheduled(array $data): ScheduledExpense
    {
        return ScheduledExpense::create($data)->load(['recurringTemplate.budgetCategory', 'recurringTemplate.financialAccount']);
    }

    public function updateScheduled(ScheduledExpense $scheduled, array $data): ScheduledExpense
    {
        $scheduled->update($data);

        return $scheduled->fresh(['recurringTemplate.budgetCategory', 'recurringTemplate.financialAccount', 'transaction']);
    }
}
