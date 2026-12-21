<?php

namespace App\Contracts\Import;

use App\Models\AccountConnection;
use App\Models\ImportBatch;
use Illuminate\Database\Eloquent\Collection;

interface MockWalletServiceInterface
{
    public function listConnections(int $userId): Collection;

    public function connect(int $userId, array $data): AccountConnection;

    public function sync(int $userId, int $connectionId): ImportBatch;

    public function disconnect(int $userId, int $connectionId): AccountConnection;
}
