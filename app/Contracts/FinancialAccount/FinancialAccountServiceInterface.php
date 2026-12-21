<?php

namespace App\Contracts\FinancialAccount;

use App\Models\FinancialAccount;
use Illuminate\Database\Eloquent\Collection;

interface FinancialAccountServiceInterface
{
    public function listAccounts(int $userId, bool $onlyActive = false): Collection;

    public function createAccount(int $userId, array $data): FinancialAccount;

    public function getAccount(int $userId, int $accountId): FinancialAccount;

    public function updateAccount(int $userId, int $accountId, array $data): FinancialAccount;

    public function deleteAccount(int $userId, int $accountId): void;
}
