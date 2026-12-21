<?php

namespace App\Contracts\FinancialAccount;

use App\Models\FinancialAccount;
use Illuminate\Database\Eloquent\Collection;

interface FinancialAccountRepositoryInterface
{
    public function listForUser(int $userId, bool $onlyActive = false): Collection;

    public function findForUser(int $userId, int $accountId): ?FinancialAccount;

    public function create(array $data): FinancialAccount;

    public function update(FinancialAccount $account, array $data): FinancialAccount;

    public function delete(FinancialAccount $account): void;

    public function calculateBalance(FinancialAccount $account): int;
}
