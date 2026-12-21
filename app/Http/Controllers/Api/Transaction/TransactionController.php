<?php

namespace App\Http\Controllers\Api\Transaction;

use App\Contracts\Transaction\TransactionServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\Transaction\StoreTransactionRequest;
use App\Http\Requests\Transaction\UpdateTransactionRequest;
use App\Http\Resources\Transaction\TransactionResource;
use App\Traits\Common\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly TransactionServiceInterface $transactionService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $paginator = $this->transactionService->listTransactions(
            $request->user()->id,
            $request->only(['period_id', 'type', 'status', 'account_id', 'category_id', 'date_from', 'date_to', 'search', 'sort_by', 'sort_dir']),
            $request->integer('per_page', 20)
        );

        return $this->paginatedResponse(TransactionResource::collection($paginator));
    }

    public function store(StoreTransactionRequest $request): JsonResponse
    {
        $transaction = $this->transactionService->createTransaction($request->user()->id, $request->validated());

        return $this->createdResponse(new TransactionResource($transaction), 'Transaksi berhasil dicatat.');
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $transaction = $this->transactionService->getTransaction($request->user()->id, $id);

        return $this->successResponse(new TransactionResource($transaction));
    }

    public function update(UpdateTransactionRequest $request, int $id): JsonResponse
    {
        $transaction = $this->transactionService->updateTransaction($request->user()->id, $id, $request->validated());

        return $this->successResponse(new TransactionResource($transaction), 'Transaksi berhasil diperbarui.');
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $this->transactionService->deleteTransaction($request->user()->id, $id);

        return $this->successResponse(null, 'Transaksi berhasil dihapus.');
    }
}
