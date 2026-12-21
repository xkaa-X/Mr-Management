<?php

namespace App\Http\Controllers\Api\Import;

use App\Contracts\Import\MockWalletServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\Import\ConnectWalletRequest;
use App\Http\Resources\Import\AccountConnectionResource;
use App\Http\Resources\Import\ImportBatchResource;
use App\Traits\Common\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WalletConnectionController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly MockWalletServiceInterface $walletService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $connections = $this->walletService->listConnections($request->user()->id);

        return $this->successResponse(AccountConnectionResource::collection($connections));
    }

    public function connect(ConnectWalletRequest $request): JsonResponse
    {
        $connection = $this->walletService->connect($request->user()->id, $request->validated());

        return $this->createdResponse(new AccountConnectionResource($connection), 'Koneksi wallet berhasil.');
    }

    public function sync(Request $request, int $id): JsonResponse
    {
        $batch = $this->walletService->sync($request->user()->id, $id);

        return $this->successResponse(new ImportBatchResource($batch), 'Sinkronisasi wallet selesai.');
    }

    public function disconnect(Request $request, int $id): JsonResponse
    {
        $connection = $this->walletService->disconnect($request->user()->id, $id);

        return $this->successResponse(new AccountConnectionResource($connection), 'Koneksi wallet diputuskan.');
    }
}
