<?php

namespace App\Contracts\Import;

use App\Models\ImportBatch;
use Illuminate\Database\Eloquent\Collection;

interface ImportBatchRepositoryInterface
{
    public function listForUser(int $userId): Collection;

    public function findForUser(int $userId, int $batchId): ?ImportBatch;

    public function create(array $data): ImportBatch;

    public function update(ImportBatch $batch, array $data): ImportBatch;
}
