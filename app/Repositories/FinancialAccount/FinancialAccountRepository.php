<?php

namespace App\Repositories\FinancialAccount;

use App\Contracts\FinancialAccount\FinancialAccountRepositoryInterface;
use App\Models\FinancialAccount;
use App\Models\Transaction;
use Illuminate\Database\Eloquent\Collection;

class FinancialAccountRepository implements FinancialAccountRepositoryInterface
{
    public function listForUser(int $userId, bool $onlyActive = false): Collection
    {
        return FinancialAccount::query()
            ->where('user_id', $userId)
            ->when($onlyActive, fn ($q) => $q->where('is_active', true))
            ->orderBy('name')
            ->get();
    }

    public function findForUser(int $userId, int $accountId): ?FinancialAccount
    {
        return FinancialAccount::query()
            ->where('user_id', $userId)
            ->whereKey($accountId)
            ->first();
    }

    public function create(array $data): FinancialAccount
    {
        return FinancialAccount::create($data);
    }

    public function update(FinancialAccount $account, array $data): FinancialAccount
    {
        $account->update($data);

        return $account->fresh();
    }

    public function delete(FinancialAccount $account): void
    {
        $account->delete();
    }

    public function calculateBalance(FinancialAccount $account): int
    {
        $inflow = (int) Transaction::query()
            ->where('user_id', $account->user_id)
            ->where('status', 'confirmed')
            ->where(function ($q) use ($account) {
                $q->where(function ($inner) use ($account) {
                    $inner->where('financial_account_id', $account->id)
                        ->whereIn('type', ['income', 'refund']);
                })->orWhere(function ($inner) use ($account) {
                    $inner->where('counter_account_id', $account->id)
                        ->where('type', 'transfer');
                });
            })
            ->sum('amount');

        $outflow = (int) Transaction::query()
            ->where('user_id', $account->user_id)
            ->where('status', 'confirmed')
            ->where('financial_account_id', $account->id)
            ->whereIn('type', ['expense', 'transfer'])
            ->sum('amount');

        return (int) $account->opening_balance + $inflow - $outflow;
    }
}
