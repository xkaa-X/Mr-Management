<?php

namespace App\Services\FinancialAccount;

use App\Contracts\FinancialAccount\FinancialAccountRepositoryInterface;
use App\Contracts\FinancialAccount\FinancialAccountServiceInterface;
use App\Models\FinancialAccount;
use App\Traits\Dashboard\CachesDashboardTrait;
use Illuminate\Database\Eloquent\Collection;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class FinancialAccountService implements FinancialAccountServiceInterface
{
    use CachesDashboardTrait;

    public function __construct(
        private readonly FinancialAccountRepositoryInterface $accountRepository,
    ) {}

    public function listAccounts(int $userId, bool $onlyActive = false): Collection
    {
        $accounts = $this->accountRepository->listForUser($userId, $onlyActive);

        return $accounts->each(function (FinancialAccount $account): void {
            $account->setAttribute('current_balance', $this->accountRepository->calculateBalance($account));
        });
    }

    public function createAccount(int $userId, array $data): FinancialAccount
    {
        $account = $this->accountRepository->create([
            'user_id' => $userId,
            'name' => $data['name'],
            'type' => $data['type'],
            'provider_name' => $data['provider_name'] ?? null,
            'masked_number' => $this->maskAccountNumber($data['masked_number'] ?? null),
            'opening_balance' => (int) ($data['opening_balance'] ?? 0),
            'is_active' => (bool) ($data['is_active'] ?? true),
        ]);

        $account->setAttribute('current_balance', $account->opening_balance);
        $this->forgetDashboardCache($userId);

        return $account;
    }

    public function getAccount(int $userId, int $accountId): FinancialAccount
    {
        $account = $this->accountRepository->findForUser($userId, $accountId);
        if (! $account) {
            throw new NotFoundHttpException('Akun keuangan tidak ditemukan.');
        }

        $account->setAttribute('current_balance', $this->accountRepository->calculateBalance($account));

        return $account;
    }

    public function updateAccount(int $userId, int $accountId, array $data): FinancialAccount
    {
        $account = $this->accountRepository->findForUser($userId, $accountId);
        if (! $account) {
            throw new NotFoundHttpException('Akun keuangan tidak ditemukan.');
        }

        if (array_key_exists('masked_number', $data)) {
            $data['masked_number'] = $this->maskAccountNumber($data['masked_number']);
        }

        $updated = $this->accountRepository->update($account, $data);
        $updated->setAttribute('current_balance', $this->accountRepository->calculateBalance($updated));
        $this->forgetDashboardCache($userId);

        return $updated;
    }

    public function deleteAccount(int $userId, int $accountId): void
    {
        $account = $this->accountRepository->findForUser($userId, $accountId);
        if (! $account) {
            throw new NotFoundHttpException('Akun keuangan tidak ditemukan.');
        }

        $this->accountRepository->delete($account);
        $this->forgetDashboardCache($userId);
    }

    private function maskAccountNumber(?string $raw): ?string
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }

        $digits = preg_replace('/\D/', '', $raw);
        if ($digits === '' || $digits === null) {
            return null;
        }

        $lastFour = substr($digits, -4);

        return '****' . $lastFour;
    }
}
