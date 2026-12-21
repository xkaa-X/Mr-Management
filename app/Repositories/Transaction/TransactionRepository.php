<?php

namespace App\Repositories\Transaction;

use App\Contracts\Transaction\TransactionRepositoryInterface;
use App\Models\Transaction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

class TransactionRepository implements TransactionRepositoryInterface
{
    public function paginateForUser(int $userId, array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        $sortBy = in_array($filters['sort_by'] ?? '', ['transaction_at', 'amount', 'created_at'], true)
            ? $filters['sort_by']
            : 'transaction_at';
        $sortDir = ($filters['sort_dir'] ?? 'desc') === 'asc' ? 'asc' : 'desc';

        return Transaction::query()
            ->with(['financialAccount', 'counterAccount', 'budgetCategory'])
            ->where('user_id', $userId)
            ->when(isset($filters['period_id']), fn ($q) => $q->where('financial_period_id', (int) $filters['period_id']))
            ->when(isset($filters['type']), fn ($q) => $q->where('type', $filters['type']))
            ->when(isset($filters['status']), fn ($q) => $q->where('status', $filters['status']))
            ->when(isset($filters['account_id']), fn ($q) => $q->where('financial_account_id', (int) $filters['account_id']))
            ->when(isset($filters['category_id']), fn ($q) => $q->where('budget_category_id', (int) $filters['category_id']))
            ->when(isset($filters['date_from']), fn ($q) => $q->whereDate('transaction_at', '>=', $filters['date_from']))
            ->when(isset($filters['date_to']), fn ($q) => $q->whereDate('transaction_at', '<=', $filters['date_to']))
            ->when(isset($filters['search']), fn ($q) => $q->where('description', 'like', '%' . $filters['search'] . '%'))
            ->orderBy($sortBy, $sortDir)
            ->orderByDesc('id')
            ->paginate(min(100, max(1, $perPage)));
    }

    public function listForPeriod(int $userId, int $periodId): Collection
    {
        return Transaction::query()
            ->with(['financialAccount', 'counterAccount', 'budgetCategory'])
            ->where('user_id', $userId)
            ->where('financial_period_id', $periodId)
            ->orderByDesc('transaction_at')
            ->orderByDesc('id')
            ->get();
    }

    public function findForUser(int $userId, int $transactionId): ?Transaction
    {
        return Transaction::query()
            ->with(['financialAccount', 'counterAccount', 'budgetCategory', 'originalTransaction'])
            ->where('user_id', $userId)
            ->whereKey($transactionId)
            ->first();
    }

    public function findByExternalReference(int $userId, string $source, string $externalReference): ?Transaction
    {
        return Transaction::query()
            ->where('user_id', $userId)
            ->where('source', $source)
            ->where('external_reference', $externalReference)
            ->first();
    }

    public function create(array $data): Transaction
    {
        return Transaction::create($data)->load(['financialAccount', 'counterAccount', 'budgetCategory']);
    }

    public function update(Transaction $transaction, array $data): Transaction
    {
        $transaction->update($data);

        return $transaction->fresh(['financialAccount', 'counterAccount', 'budgetCategory']);
    }

    public function delete(Transaction $transaction): void
    {
        $transaction->delete();
    }

    public function sumConfirmedIncomeForPeriod(int $userId, int $periodId): int
    {
        return (int) Transaction::query()
            ->where('user_id', $userId)
            ->where('financial_period_id', $periodId)
            ->where('status', 'confirmed')
            ->where('type', 'income')
            ->sum('amount');
    }

    public function sumConfirmedNetExpenseForPeriod(int $userId, int $periodId): int
    {
        $expense = (int) Transaction::query()
            ->where('user_id', $userId)
            ->where('financial_period_id', $periodId)
            ->where('status', 'confirmed')
            ->where('type', 'expense')
            ->sum('amount');

        $refund = (int) Transaction::query()
            ->where('user_id', $userId)
            ->where('financial_period_id', $periodId)
            ->where('status', 'confirmed')
            ->where('type', 'refund')
            ->sum('amount');

        return max(0, $expense - $refund);
    }

    public function sumRefundedForOriginal(int $originalTransactionId): int
    {
        return (int) Transaction::query()
            ->where('original_transaction_id', $originalTransactionId)
            ->where('type', 'refund')
            ->where('status', 'confirmed')
            ->sum('amount');
    }
}
