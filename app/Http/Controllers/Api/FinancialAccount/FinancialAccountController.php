<?php

namespace App\Http\Controllers\Api\FinancialAccount;

use App\Contracts\FinancialAccount\FinancialAccountServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\FinancialAccount\StoreFinancialAccountRequest;
use App\Http\Requests\FinancialAccount\UpdateFinancialAccountRequest;
use App\Http\Resources\FinancialAccount\FinancialAccountResource;
use App\Traits\Common\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FinancialAccountController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly FinancialAccountServiceInterface $accountService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $accounts = $this->accountService->listAccounts($request->user()->id, $request->boolean('only_active'));

        return $this->successResponse(FinancialAccountResource::collection($accounts));
    }

    public function store(StoreFinancialAccountRequest $request): JsonResponse
    {
        $account = $this->accountService->createAccount($request->user()->id, $request->validated());

        return $this->createdResponse(new FinancialAccountResource($account), 'Akun keuangan ditambahkan.');
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $account = $this->accountService->getAccount($request->user()->id, $id);

        return $this->successResponse(new FinancialAccountResource($account));
    }

    public function update(UpdateFinancialAccountRequest $request, int $id): JsonResponse
    {
        $account = $this->accountService->updateAccount($request->user()->id, $id, $request->validated());

        return $this->successResponse(new FinancialAccountResource($account), 'Akun keuangan diperbarui.');
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $this->accountService->deleteAccount($request->user()->id, $id);

        return $this->successResponse(null, 'Akun keuangan dihapus.');
    }
}
