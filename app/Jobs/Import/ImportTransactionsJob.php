<?php

namespace App\Jobs\Import;

use App\Contracts\Import\CsvImportServiceInterface;
use App\Models\ImportBatch;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

class ImportTransactionsJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    /** @var list<int> */
    public array $backoff = [10, 30, 60];

    public function __construct(
        public readonly int $batchId,
        public readonly string $storedPath,
    ) {}

    public function handle(CsvImportServiceInterface $csvImportService): void
    {
        $batch = ImportBatch::find($this->batchId);
        if (! $batch) {
            return;
        }

        $csvImportService->processBatch($batch, $this->storedPath);
    }

    public function failed(?Throwable $exception): void
    {
        $batch = ImportBatch::find($this->batchId);
        if (! $batch) {
            return;
        }

        $batch->update([
            'status' => 'failed',
            'error_summary' => [
                'fatal' => $exception?->getMessage() ?? 'Import job gagal diproses.',
            ],
            'completed_at' => now(),
        ]);
    }
}
