<?php

namespace App\Repositories\Import;

use App\Contracts\Import\ImportBatchRepositoryInterface;
use App\Models\ImportBatch;
use Illuminate\Database\Eloquent\Collection;

class ImportBatchRepository implements ImportBatchRepositoryInterface
{
    public function listForUser(int $userId): Collection
    {
        return ImportBatch::query()
            ->where('user_id', $userId)
            ->orderByDesc('created_at')
            ->get();
    }

    public function findForUser(int $userId, int $batchId): ?ImportBatch
    {
        return ImportBatch::query()
            ->where('user_id', $userId)
            ->whereKey($batchId)
            ->first();
    }

    public function create(array $data): ImportBatch
    {
        return ImportBatch::create($data);
    }

    public function update(ImportBatch $batch, array $data): ImportBatch
    {
        $batch->update($data);

        return $batch->fresh();
    }
}
