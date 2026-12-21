<?php

namespace App\Contracts\Transaction;

use App\Models\Transaction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Collection;

interface TransactionRepositoryInterface
{
    public function paginateForUser(int $userId, array $filters = [], int $perPage = 20): LengthAwarePaginator;

    public function listForPeriod(int $userId, int $periodId): Collection;

    public function findForUser(int $userId, int $transactionId): ?Transaction;

    public function findByExternalReference(int $userId, string $source, string $externalReference): ?Transaction;

    public function create(array $data): Transaction;

    public function update(Transaction $transaction, array $data): Transaction;

    public function delete(Transaction $transaction): void;

    public function sumConfirmedIncomeForPeriod(int $userId, int $periodId): int;

    public function sumConfirmedNetExpenseForPeriod(int $userId, int $periodId): int;

    public function sumRefundedForOriginal(int $originalTransactionId): int;
}
