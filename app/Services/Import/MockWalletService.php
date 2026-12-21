<?php

namespace App\Services\Import;

use App\Contracts\FinancialAccount\FinancialAccountRepositoryInterface;
use App\Contracts\Import\ImportBatchRepositoryInterface;
use App\Contracts\Import\MockWalletServiceInterface;
use App\Contracts\Transaction\TransactionRepositoryInterface;
use App\Contracts\Transaction\TransactionServiceInterface;
use App\Models\AccountConnection;
use App\Models\ImportBatch;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

class MockWalletService implements MockWalletServiceInterface
{
    public function __construct(
        private readonly FinancialAccountRepositoryInterface $accountRepository,
        private readonly ImportBatchRepositoryInterface $batchRepository,
        private readonly TransactionRepositoryInterface $transactionRepository,
        private readonly TransactionServiceInterface $transactionService,
    ) {}

    public function listConnections(int $userId): Collection
    {
        return AccountConnection::query()
            ->with('financialAccount')
            ->where('user_id', $userId)
            ->orderByDesc('created_at')
            ->get();
    }

    public function connect(int $userId, array $data): AccountConnection
    {
        $account = $this->accountRepository->findForUser($userId, (int) $data['financial_account_id']);
        if (! $account) {
            throw new NotFoundHttpException('Akun keuangan tidak ditemukan.');
        }

        return AccountConnection::updateOrCreate(
            [
                'user_id' => $userId,
                'provider' => $data['provider'] ?? 'mock_wallet',
                'external_account_ref' => $data['external_account_ref'],
            ],
            [
                'financial_account_id' => $account->id,
                'status' => 'connected',
                'consent_at' => now(),
                'disconnected_at' => null,
            ]
        );
    }

    public function sync(int $userId, int $connectionId): ImportBatch
    {
        $connection = AccountConnection::query()
            ->where('user_id', $userId)
            ->whereKey($connectionId)
            ->first();

        if (! $connection || $connection->status !== 'connected') {
            throw new NotFoundHttpException('Koneksi wallet aktif tidak ditemukan.');
        }

        return DB::transaction(function () use ($userId, $connection): ImportBatch {
            $today = now()->toDateString();
            $mockRows = [
                [
                    'external_reference' => 'mock-' . $connection->id . '-' . $today . '-1',
                    'type' => 'expense',
                    'amount' => 25000,
                    'description' => 'Mock Wallet - Kopi Harian',
                    'transaction_at' => $today,
                ],
                [
                    'external_reference' => 'mock-' . $connection->id . '-' . $today . '-2',
                    'type' => 'income',
                    'amount' => 150000,
                    'description' => 'Mock Wallet - Cashback Promo',
                    'transaction_at' => $today,
                ],
            ];

            $imported = 0;
            $rejected = 0;

            foreach ($mockRows as $row) {
                if ($this->transactionRepository->findByExternalReference($userId, 'wallet', $row['external_reference'])) {
                    $rejected++;
                    continue;
                }

                $this->transactionService->createTransaction($userId, [
                    'financial_account_id' => $connection->financial_account_id,
                    'type' => $row['type'],
                    'source' => 'wallet',
                    'status' => 'confirmed',
                    'amount' => $row['amount'],
                    'description' => $row['description'],
                    'transaction_at' => $row['transaction_at'],
                    'external_reference' => $row['external_reference'],
                ]);
                $imported++;
            }

            $connection->update(['last_synced_at' => now()]);

            return $this->batchRepository->create([
                'user_id' => $userId,
                'financial_account_id' => $connection->financial_account_id,
                'account_connection_id' => $connection->id,
                'file_name' => 'mock-wallet-sync-' . $today,
                'status' => 'completed',
                'total_rows' => count($mockRows),
                'imported_rows' => $imported,
                'rejected_rows' => $rejected,
                'completed_at' => now(),
            ]);
        });
    }

    public function disconnect(int $userId, int $connectionId): AccountConnection
    {
        $connection = AccountConnection::query()
            ->where('user_id', $userId)
            ->whereKey($connectionId)
            ->first();

        if (! $connection) {
            throw new NotFoundHttpException('Koneksi wallet tidak ditemukan.');
        }

        $connection->update([
            'status' => 'disconnected',
            'encrypted_token' => null,
            'disconnected_at' => now(),
        ]);

        return $connection->fresh();
    }
}
