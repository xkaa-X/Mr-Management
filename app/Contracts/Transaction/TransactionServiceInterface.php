<?php

namespace App\Contracts\Transaction;

use App\Models\Transaction;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface TransactionServiceInterface
{
    public function listTransactions(int $userId, array $filters = [], int $perPage = 20): LengthAwarePaginator;

    public function createTransaction(int $userId, array $data): Transaction;

    public function getTransaction(int $userId, int $transactionId): Transaction;

    public function updateTransaction(int $userId, int $transactionId, array $data): Transaction;

    public function deleteTransaction(int $userId, int $transactionId): void;
}
