<?php

namespace App\Services\RecurringExpense;

use App\Contracts\Budget\BudgetCategoryRepositoryInterface;
use App\Contracts\FinancialAccount\FinancialAccountRepositoryInterface;
use App\Contracts\FinancialPeriod\FinancialPeriodServiceInterface;
use App\Contracts\RecurringExpense\RecurringExpenseRepositoryInterface;
use App\Contracts\RecurringExpense\RecurringExpenseServiceInterface;
use App\Contracts\Transaction\TransactionServiceInterface;
use App\Models\RecurringExpenseTemplate;
use App\Models\ScheduledExpense;
use App\Traits\Dashboard\CachesDashboardTrait;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class RecurringExpenseService implements RecurringExpenseServiceInterface
{
    use CachesDashboardTrait;

    public function __construct(
        private readonly RecurringExpenseRepositoryInterface $recurringRepository,
        private readonly FinancialPeriodServiceInterface $periodService,
        private readonly BudgetCategoryRepositoryInterface $categoryRepository,
        private readonly FinancialAccountRepositoryInterface $accountRepository,
        private readonly TransactionServiceInterface $transactionService,
    ) {}

    public function listTemplates(int $userId): Collection
    {
        return $this->recurringRepository->listTemplatesForUser($userId);
    }

    public function createTemplate(int $userId, array $data): RecurringExpenseTemplate
    {
        $category = $this->categoryRepository->findAvailableForUser($userId, (int) $data['budget_category_id']);
        if (! $category) {
            throw new NotFoundHttpException('Kategori anggaran tidak ditemukan.');
        }

        if (! empty($data['financial_account_id'])) {
            $account = $this->accountRepository->findForUser($userId, (int) $data['financial_account_id']);
            if (! $account) {
                throw new NotFoundHttpException('Akun keuangan tidak ditemukan.');
            }
        }

        return DB::transaction(function () use ($userId, $data): RecurringExpenseTemplate {
            $template = $this->recurringRepository->createTemplate([
                'user_id' => $userId,
                'budget_category_id' => (int) $data['budget_category_id'],
                'financial_account_id' => $data['financial_account_id'] ?? null,
                'title' => $data['title'],
                'amount' => (int) $data['amount'],
                'due_day' => (int) $data['due_day'],
                'frequency' => $data['frequency'] ?? 'monthly',
                'is_active' => (bool) ($data['is_active'] ?? true),
                'next_due_date' => $data['next_due_date'] ?? null,
            ]);

            $this->generateForPeriod($userId);

            return $template;
        });
    }

    public function updateTemplate(int $userId, int $templateId, array $data): RecurringExpenseTemplate
    {
        $template = $this->recurringRepository->findTemplateForUser($userId, $templateId);
        if (! $template) {
            throw new NotFoundHttpException('Template tagihan tidak ditemukan.');
        }

        return $this->recurringRepository->updateTemplate($template, $data);
    }

    public function deleteTemplate(int $userId, int $templateId): void
    {
        $template = $this->recurringRepository->findTemplateForUser($userId, $templateId);
        if (! $template) {
            throw new NotFoundHttpException('Template tagihan tidak ditemukan.');
        }

        $this->recurringRepository->deleteTemplate($template);
    }

    public function listScheduled(int $userId, ?int $periodId = null): Collection
    {
        $period = $periodId !== null
            ? $this->periodService->getPeriod($userId, $periodId)
            : $this->periodService->getOrCreateActivePeriod($userId);

        return $this->recurringRepository->listScheduledForPeriod($userId, $period->id);
    }

    public function generateForPeriod(int $userId, ?int $periodId = null): int
    {
        $period = $periodId !== null
            ? $this->periodService->getPeriod($userId, $periodId)
            : $this->periodService->getOrCreateActivePeriod($userId);

        $templates = $this->recurringRepository->listTemplatesForUser($userId)
            ->where('is_active', true);

        $start = CarbonImmutable::parse($period->start_date);
        $end = CarbonImmutable::parse($period->end_date);
        $createdCount = 0;

        foreach ($templates as $template) {
            $dueDates = $this->resolveDueDatesInRange($template, $start, $end);
            foreach ($dueDates as $dueDate) {
                if (! $this->recurringRepository->scheduledExists($template->id, $period->id, $dueDate)) {
                    $status = CarbonImmutable::parse($dueDate)->lt(CarbonImmutable::today()) ? 'overdue' : 'planned';
                    $this->recurringRepository->createScheduled([
                        'user_id' => $userId,
                        'recurring_template_id' => $template->id,
                        'financial_period_id' => $period->id,
                        'due_date' => $dueDate,
                        'expected_amount' => $template->amount,
                        'status' => $status,
                    ]);
                    $createdCount++;
                }
            }
        }

        $this->forgetDashboardCache($userId, $period->id);

        return $createdCount;
    }

    public function payScheduled(int $userId, int $scheduledId, array $data): ScheduledExpense
    {
        return DB::transaction(function () use ($userId, $scheduledId, $data): ScheduledExpense {
            $scheduled = $this->recurringRepository->findScheduledForUser($userId, $scheduledId);
            if (! $scheduled) {
                throw new NotFoundHttpException('Tagihan terjadwal tidak ditemukan.');
            }

            if ($scheduled->status === 'paid' || $scheduled->transaction_id !== null) {
                throw ValidationException::withMessages([
                    'scheduled_expense' => ['Tagihan ini sudah dibayar dan terhubung ke transaksi.'],
                ]);
            }

            if ($scheduled->status === 'cancelled') {
                throw ValidationException::withMessages([
                    'scheduled_expense' => ['Tagihan yang sudah dibatalkan tidak dapat dibayar.'],
                ]);
            }

            $template = $scheduled->recurringTemplate;
            $accountId = (int) ($data['financial_account_id'] ?? $template->financial_account_id);
            if ($accountId <= 0) {
                throw ValidationException::withMessages([
                    'financial_account_id' => ['Akun pembayaran wajib dipilih.'],
                ]);
            }

            $transaction = $this->transactionService->createTransaction($userId, [
                'financial_period_id' => $scheduled->financial_period_id,
                'financial_account_id' => $accountId,
                'budget_category_id' => $template->budget_category_id,
                'type' => 'expense',
                'source' => 'manual',
                'status' => 'confirmed',
                'amount' => (int) ($data['amount'] ?? $scheduled->expected_amount),
                'description' => $template->title,
                'notes' => $data['notes'] ?? 'Pembayaran tagihan rutin',
                'transaction_at' => $data['paid_at'] ?? CarbonImmutable::today()->toDateString(),
            ]);

            $updated = $this->recurringRepository->updateScheduled($scheduled, [
                'transaction_id' => $transaction->id,
                'status' => 'paid',
            ]);

            $this->forgetDashboardCache($userId, $scheduled->financial_period_id);

            return $updated;
        });
    }

    public function cancelScheduled(int $userId, int $scheduledId): ScheduledExpense
    {
        $scheduled = $this->recurringRepository->findScheduledForUser($userId, $scheduledId);
        if (! $scheduled) {
            throw new NotFoundHttpException('Tagihan terjadwal tidak ditemukan.');
        }

        if ($scheduled->status === 'paid') {
            throw ValidationException::withMessages([
                'scheduled_expense' => ['Tagihan yang sudah dibayar tidak dapat dibatalkan.'],
            ]);
        }

        $updated = $this->recurringRepository->updateScheduled($scheduled, ['status' => 'cancelled']);
        $this->forgetDashboardCache($userId, $scheduled->financial_period_id);

        return $updated;
    }

    /**
     * @return list<string>
     */
    private function resolveDueDatesInRange(
        RecurringExpenseTemplate $template,
        CarbonImmutable $start,
        CarbonImmutable $end
    ): array {
        $dates = [];

        if ($template->frequency === 'weekly') {
            $cursor = $template->next_due_date
                ? CarbonImmutable::parse($template->next_due_date)
                : $start;

            while ($cursor->lt($start)) {
                $cursor = $cursor->addWeek();
            }
            while ($cursor->lte($end)) {
                $dates[] = $cursor->toDateString();
                $cursor = $cursor->addWeek();
            }

            return $dates;
        }

        $cursorMonth = $start->startOfMonth();
        $endMonth = $end->startOfMonth();

        while ($cursorMonth->lte($endMonth)) {
            $day = min($template->due_day, $cursorMonth->daysInMonth);
            $candidate = $cursorMonth->day($day);

            if ($candidate->gte($start) && $candidate->lte($end)) {
                $dates[] = $candidate->toDateString();
            }

            $cursorMonth = $cursorMonth->addMonthNoOverflow();
        }

        return $dates;
    }
}
