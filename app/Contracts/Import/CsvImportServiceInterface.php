<?php

namespace App\Contracts\Import;

use App\Models\ImportBatch;
use Illuminate\Http\UploadedFile;

interface CsvImportServiceInterface
{
    public function preview(int $userId, UploadedFile $file): array;

    public function dispatchImport(int $userId, UploadedFile $file, int $accountId): ImportBatch;

    public function processBatch(ImportBatch $batch, string $storedPath): ImportBatch;

    public function getBatchStatus(int $userId, int $batchId): ImportBatch;
}
