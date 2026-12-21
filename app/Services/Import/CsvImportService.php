<?php

namespace App\Services\Import;

use App\Contracts\FinancialAccount\FinancialAccountRepositoryInterface;
use App\Contracts\Import\CsvImportServiceInterface;
use App\Contracts\Import\ImportBatchRepositoryInterface;
use App\Contracts\Transaction\TransactionRepositoryInterface;
use App\Contracts\Transaction\TransactionServiceInterface;
use App\Jobs\Import\ImportTransactionsJob;
use App\Models\ImportBatch;
use App\Traits\Common\SanitizesCsvTrait;
use Carbon\CarbonImmutable;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Throwable;

class CsvImportService implements CsvImportServiceInterface
{
    use SanitizesCsvTrait;

    public function __construct(
        private readonly ImportBatchRepositoryInterface $batchRepository,
        private readonly FinancialAccountRepositoryInterface $accountRepository,
        private readonly TransactionRepositoryInterface $transactionRepository,
        private readonly TransactionServiceInterface $transactionService,
    ) {}

    public function preview(int $userId, UploadedFile $file): array
    {
        $rows = $this->parseCsv($file->getRealPath());
        $valid = [];
        $errors = [];

        foreach ($rows as $index => $row) {
            $parsed = $this->validateRow($row, $index + 2);
            if ($parsed['valid']) {
                $extRef = $parsed['data']['external_reference'];
                $isDuplicate = $this->transactionRepository->findByExternalReference($userId, 'csv', $extRef) !== null;
                $parsed['data']['is_duplicate'] = $isDuplicate;
                $valid[] = $parsed['data'];
            } else {
                $errors[] = $parsed['error'];
            }
        }

        return [
            'total_rows' => count($rows),
            'valid_count' => count($valid),
            'error_count' => count($errors),
            'preview' => array_slice($valid, 0, 50),
            'errors' => array_slice($errors, 0, 50),
        ];
    }

    public function dispatchImport(int $userId, UploadedFile $file, int $accountId): ImportBatch
    {
        $account = $this->accountRepository->findForUser($userId, $accountId);
        if (! $account) {
            throw new NotFoundHttpException('Akun keuangan tidak ditemukan.');
        }

        $storedPath = $file->store('imports/' . $userId, 'local');
        if (! $storedPath) {
            throw ValidationException::withMessages([
                'file' => ['Gagal menyimpan file CSV.'],
            ]);
        }

        $batch = $this->batchRepository->create([
            'user_id' => $userId,
            'financial_account_id' => $account->id,
            'file_name' => basename($this->sanitizeCsvValue($file->getClientOriginalName())),
            'status' => 'pending',
            'total_rows' => 0,
            'imported_rows' => 0,
            'rejected_rows' => 0,
        ]);

        ImportTransactionsJob::dispatch($batch->id, $storedPath);

        return $batch->fresh();
    }

    public function processBatch(ImportBatch $batch, string $storedPath): ImportBatch
    {
        $this->batchRepository->update($batch, ['status' => 'processing']);

        $fullPath = Storage::disk('local')->path($storedPath);
        if (! is_file($fullPath)) {
            return $this->batchRepository->update($batch, [
                'status' => 'failed',
                'error_summary' => ['fatal' => 'File import tidak ditemukan.'],
                'completed_at' => now(),
            ]);
        }

        $rows = $this->parseCsv($fullPath);
        $imported = 0;
        $rejected = 0;
        $errors = [];

        foreach ($rows as $index => $row) {
            $parsed = $this->validateRow($row, $index + 2);
            if (! $parsed['valid']) {
                $rejected++;
                $errors[] = $parsed['error'];
                continue;
            }

            $data = $parsed['data'];
            $existing = $this->transactionRepository->findByExternalReference(
                $batch->user_id,
                'csv',
                $data['external_reference']
            );

            if ($existing) {
                $rejected++;
                $errors[] = [
                    'row' => $index + 2,
                    'reason' => 'Duplikat: referensi eksternal sudah ada.',
                ];
                continue;
            }

            try {
                $this->transactionService->createTransaction($batch->user_id, [
                    'financial_account_id' => $batch->financial_account_id,
                    'type' => $data['type'],
                    'source' => 'csv',
                    'status' => 'confirmed',
                    'amount' => $data['amount'],
                    'description' => $data['description'],
                    'transaction_at' => $data['transaction_at'],
                    'external_reference' => $data['external_reference'],
                ]);
                $imported++;
            } catch (Throwable $e) {
                $rejected++;
                $errors[] = [
                    'row' => $index + 2,
                    'reason' => $e->getMessage(),
                ];
            }
        }

        Storage::disk('local')->delete($storedPath);

        return $this->batchRepository->update($batch, [
            'status' => 'completed',
            'total_rows' => count($rows),
            'imported_rows' => $imported,
            'rejected_rows' => $rejected,
            'error_summary' => array_slice($errors, 0, 100),
            'completed_at' => now(),
        ]);
    }

    public function getBatchStatus(int $userId, int $batchId): ImportBatch
    {
        $batch = $this->batchRepository->findForUser($userId, $batchId);
        if (! $batch) {
            throw new NotFoundHttpException('Batch import tidak ditemukan.');
        }

        return $batch;
    }

    /**
     * @return list<array<string, string>>
     */
    private function parseCsv(string $path): array
    {
        $handle = fopen($path, 'rb');
        if (! $handle) {
            return [];
        }

        $header = fgetcsv($handle);
        if (! is_array($header)) {
            fclose($handle);

            return [];
        }

        $normalizedHeader = array_map(
            fn ($h) => strtolower(trim((string) preg_replace('/^\xEF\xBB\xBF/', '', (string) $h))),
            $header
        );

        $rows = [];
        while (($line = fgetcsv($handle)) !== false) {
            if (count($line) === 1 && ($line[0] === null || trim((string) $line[0]) === '')) {
                continue;
            }
            $assoc = [];
            foreach ($normalizedHeader as $idx => $col) {
                $assoc[$col] = isset($line[$idx]) ? trim((string) $line[$idx]) : '';
            }
            $rows[] = $assoc;
        }

        fclose($handle);

        return $rows;
    }

    /**
     * @return array{valid: bool, data?: array<string, mixed>, error?: array<string, mixed>}
     */
    private function validateRow(array $row, int $rowNumber): array
    {
        $dateRaw = $row['date'] ?? $row['transaction_at'] ?? '';
        $descRaw = $row['description'] ?? $row['name'] ?? '';
        $amountRaw = $row['amount'] ?? '';
        $typeRaw = strtolower($row['type'] ?? 'expense');

        if ($dateRaw === '' || $descRaw === '' || $amountRaw === '') {
            return [
                'valid' => false,
                'error' => ['row' => $rowNumber, 'reason' => 'Kolom date, description, atau amount kosong.'],
            ];
        }

        try {
            $date = CarbonImmutable::parse($dateRaw)->toDateString();
        } catch (Throwable) {
            return [
                'valid' => false,
                'error' => ['row' => $rowNumber, 'reason' => 'Format tanggal tidak valid: ' . $dateRaw],
            ];
        }

        if (! is_numeric($amountRaw) || (int) $amountRaw <= 0) {
            return [
                'valid' => false,
                'error' => ['row' => $rowNumber, 'reason' => 'Nominal harus bilangan bulat positif.'],
            ];
        }

        if (! in_array($typeRaw, ['income', 'expense'], true)) {
            return [
                'valid' => false,
                'error' => ['row' => $rowNumber, 'reason' => 'Tipe transaksi tidak valid (harus income atau expense).'],
            ];
        }

        $description = $this->sanitizeCsvValue($descRaw);
        $amount = (int) $amountRaw;
        $extRef = ! empty($row['external_reference'])
            ? substr($this->sanitizeCsvValue($row['external_reference']), 0, 191)
            : hash('sha256', implode('|', [$date, $typeRaw, (string) $amount, $description]));

        return [
            'valid' => true,
            'data' => [
                'transaction_at' => $date,
                'description' => $description,
                'amount' => $amount,
                'type' => $typeRaw,
                'external_reference' => $extRef,
            ],
        ];
    }
}
