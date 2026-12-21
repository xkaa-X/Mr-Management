<?php

namespace App\Services\Calendar;

use App\Contracts\Calendar\CalendarServiceInterface;
use App\Contracts\FinancialPeriod\FinancialPeriodServiceInterface;
use App\Contracts\RecurringExpense\RecurringExpenseRepositoryInterface;
use App\Contracts\Transaction\TransactionRepositoryInterface;

class CalendarService implements CalendarServiceInterface
{
    public function __construct(
        private readonly FinancialPeriodServiceInterface $periodService,
        private readonly RecurringExpenseRepositoryInterface $recurringRepository,
        private readonly TransactionRepositoryInterface $transactionRepository,
    ) {}

    public function getEvents(int $userId, ?int $periodId = null, ?string $startDate = null, ?string $endDate = null): array
    {
        $period = $periodId !== null
            ? $this->periodService->getPeriod($userId, $periodId)
            : $this->periodService->getOrCreateActivePeriod($userId);

        $from = $startDate ?? $period->start_date->toDateString();
        $to = $endDate ?? $period->end_date->toDateString();

        $events = [];

        $events[] = [
            'id' => 'payday-' . $period->id,
            'kind' => 'payday',
            'marker' => 'planned',
            'title' => 'Tanggal Gajian (' . $period->label . ')',
            'date' => $period->start_date->toDateString(),
            'amount' => null,
            'status' => $period->status,
        ];

        $scheduled = $this->recurringRepository->listScheduledForPeriod($userId, $period->id);
        foreach ($scheduled as $bill) {
            $due = $bill->due_date->toDateString();
            if ($due < $from || $due > $to) {
                continue;
            }
            $events[] = [
                'id' => 'bill-' . $bill->id,
                'kind' => 'scheduled_bill',
                'marker' => $bill->status === 'paid' ? 'actual' : 'planned',
                'title' => $bill->recurringTemplate?->title ?? 'Tagihan',
                'date' => $due,
                'amount' => (int) $bill->expected_amount,
                'status' => $bill->status,
                'transaction_id' => $bill->transaction_id,
            ];
        }

        $transactions = $this->transactionRepository->listForPeriod($userId, $period->id);
        foreach ($transactions as $tx) {
            $txDate = $tx->transaction_at->toDateString();
            if ($txDate < $from || $txDate > $to) {
                continue;
            }
            $events[] = [
                'id' => 'tx-' . $tx->id,
                'kind' => 'transaction',
                'marker' => 'actual',
                'type' => $tx->type,
                'title' => $tx->description,
                'date' => $txDate,
                'amount' => (int) $tx->amount,
                'status' => $tx->status,
                'account' => $tx->financialAccount?->name,
                'category' => $tx->budgetCategory?->name,
            ];
        }

        usort($events, fn (array $a, array $b) => strcmp($a['date'], $b['date']));

        return [
            'period_id' => $period->id,
            'start_date' => $from,
            'end_date' => $to,
            'events' => $events,
        ];
    }
}
