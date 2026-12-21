<?php

namespace App\Services\Transaction;

use App\Contracts\Budget\BudgetCategoryRepositoryInterface;
use App\Contracts\FinancialAccount\FinancialAccountRepositoryInterface;
use App\Contracts\FinancialPeriod\FinancialPeriodRepositoryInterface;
use App\Contracts\FinancialPeriod\FinancialPeriodServiceInterface;
use App\Contracts\Transaction\TransactionRepositoryInterface;
use App\Contracts\Transaction\TransactionServiceInterface;
use App\Models\Transaction;
use App\Traits\Dashboard\CachesDashboardTrait;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class TransactionService implements TransactionServiceInterface
{
    use CachesDashboardTrait;

    public function __construct(
        private readonly TransactionRepositoryInterface $transactionRepository,
        private readonly FinancialAccountRepositoryInterface $accountRepository,
        private readonly FinancialPeriodRepositoryInterface $periodRepository,
        private readonly FinancialPeriodServiceInterface $periodService,
        private readonly BudgetCategoryRepositoryInterface $categoryRepository,
    ) {}

    public function listTransactions(int $userId, array $filters = [], int $perPage = 20): LengthAwarePaginator
    {
        return $this->transactionRepository->paginateForUser($userId, $filters, $perPage);
    }

    public function createTransaction(int $userId, array $data): Transaction
    {
        return DB::transaction(function () use ($userId, $data): Transaction {
            $type = $data['type'];
            $source = $data['source'] ?? 'manual';

            if (! empty($data['external_reference'])) {
                $existing = $this->transactionRepository->findByExternalReference($userId, $source, $data['external_reference']);
                if ($existing) {
                    throw ValidationException::withMessages([
                        'external_reference' => ['Transaksi dengan referensi eksternal ini sudah tercatat.'],
                    ]);
                }
            }

            $account = $this->accountRepository->findForUser($userId, (int) $data['financial_account_id']);
            if (! $account) {
                throw new NotFoundHttpException('Akun sumber dana tidak ditemukan.');
            }

            $counterAccountId = null;
            if ($type === 'transfer') {
                if (empty($data['counter_account_id'])) {
                    throw ValidationException::withMessages([
                        'counter_account_id' => ['Akun tujuan wajib diisi untuk transaksi transfer.'],
                    ]);
                }
                if ((int) $data['counter_account_id'] === $account->id) {
                    throw ValidationException::withMessages([
                        'counter_account_id' => ['Akun tujuan tidak boleh sama dengan akun sumber.'],
                    ]);
                }
                $counterAccount = $this->accountRepository->findForUser($userId, (int) $data['counter_account_id']);
                if (! $counterAccount) {
                    throw new NotFoundHttpException('Akun tujuan transfer tidak ditemukan.');
                }
                $counterAccountId = $counterAccount->id;
            }

            $categoryId = null;
            if (in_array($type, ['expense', 'refund'], true) && ! empty($data['budget_category_id'])) {
                $category = $this->categoryRepository->findAvailableForUser($userId, (int) $data['budget_category_id']);
                if (! $category) {
                    throw new NotFoundHttpException('Kategori anggaran tidak ditemukan.');
                }
                $categoryId = $category->id;
            }

            $originalTransactionId = null;
            if ($type === 'refund') {
                if (empty($data['original_transaction_id'])) {
                    throw ValidationException::withMessages([
                        'original_transaction_id' => ['Transaksi asal wajib dipilih untuk refund.'],
                    ]);
                }
                $original = $this->transactionRepository->findForUser($userId, (int) $data['original_transaction_id']);
                if (! $original || $original->type !== 'expense') {
                    throw ValidationException::withMessages([
                        'original_transaction_id' => ['Transaksi asal harus berupa transaksi pengeluaran milik Anda.'],
                    ]);
                }
                $alreadyRefunded = $this->transactionRepository->sumRefundedForOriginal($original->id);
                if (($alreadyRefunded + (int) $data['amount']) > $original->amount) {
                    throw ValidationException::withMessages([
                        'amount' => ['Nominal refund melebihi sisa nilai transaksi asal.'],
                    ]);
                }
                $originalTransactionId = $original->id;
                $categoryId = $categoryId ?? $original->budget_category_id;
            }

            $periodId = $this->resolvePeriodId($userId, $data['financial_period_id'] ?? null, $data['transaction_at']);

            $transaction = $this->transactionRepository->create([
                'user_id' => $userId,
                'financial_period_id' => $periodId,
                'financial_account_id' => $account->id,
                'counter_account_id' => $counterAccountId,
                'budget_category_id' => $categoryId,
                'original_transaction_id' => $originalTransactionId,
                'type' => $type,
                'source' => $source,
                'status' => $data['status'] ?? 'confirmed',
                'amount' => (int) $data['amount'],
                'description' => $data['description'],
                'notes' => $data['notes'] ?? null,
                'transaction_at' => $data['transaction_at'],
                'transfer_group_id' => $type === 'transfer' ? (string) Str::uuid() : null,
                'external_reference' => $data['external_reference'] ?? null,
            ]);

            $this->forgetDashboardCache($userId, $periodId);

            return $transaction;
        });
    }

    public function getTransaction(int $userId, int $transactionId): Transaction
    {
        $transaction = $this->transactionRepository->findForUser($userId, $transactionId);
        if (! $transaction) {
            throw new NotFoundHttpException('Transaksi tidak ditemukan.');
        }

        return $transaction;
    }

    public function updateTransaction(int $userId, int $transactionId, array $data): Transaction
    {
        return DB::transaction(function () use ($userId, $transactionId, $data): Transaction {
            $transaction = $this->getTransaction($userId, $transactionId);

            if (isset($data['financial_account_id'])) {
                $account = $this->accountRepository->findForUser($userId, (int) $data['financial_account_id']);
                if (! $account) {
                    throw new NotFoundHttpException('Akun sumber dana tidak ditemukan.');
                }
            }

            if (isset($data['budget_category_id'])) {
                $category = $this->categoryRepository->findAvailableForUser($userId, (int) $data['budget_category_id']);
                if (! $category) {
                    throw new NotFoundHttpException('Kategori anggaran tidak ditemukan.');
                }
            }

            if (isset($data['transaction_at']) && ! isset($data['financial_period_id'])) {
                $data['financial_period_id'] = $this->resolvePeriodId($userId, null, $data['transaction_at']);
            }

            $updated = $this->transactionRepository->update($transaction, $data);
            $this->forgetDashboardCache($userId, $updated->financial_period_id);

            return $updated;
        });
    }

    public function deleteTransaction(int $userId, int $transactionId): void
    {
        $transaction = $this->getTransaction($userId, $transactionId);
        $periodId = $transaction->financial_period_id;

        if ($transaction->scheduledExpense()->exists()) {
            throw ValidationException::withMessages([
                'transaction' => ['Transaksi yang terhubung dengan tagihan terjadwal tidak dapat dihapus langsung.'],
            ]);
        }

        $this->transactionRepository->delete($transaction);
        $this->forgetDashboardCache($userId, $periodId);
    }

    private function resolvePeriodId(int $userId, ?int $explicitPeriodId, string $transactionAt): int
    {
        if ($explicitPeriodId !== null) {
            return $this->periodService->getPeriod($userId, $explicitPeriodId)->id;
        }

        $containing = $this->periodRepository->findContainingDate($userId, $transactionAt);
        if ($containing) {
            return $containing->id;
        }

        return $this->periodService->getOrCreateActivePeriod($userId)->id;
    }
}
