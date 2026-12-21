<?php

namespace App\Http\Controllers\Api\FinancialPeriod;

use App\Contracts\FinancialPeriod\FinancialPeriodServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\FinancialPeriod\StoreFinancialPeriodRequest;
use App\Http\Resources\FinancialPeriod\FinancialPeriodResource;
use App\Traits\Common\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FinancialPeriodController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly FinancialPeriodServiceInterface $periodService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $periods = $this->periodService->listPeriods($request->user()->id);

        return $this->successResponse(FinancialPeriodResource::collection($periods));
    }

    public function active(Request $request): JsonResponse
    {
        $period = $this->periodService->getOrCreateActivePeriod($request->user()->id);

        return $this->successResponse(new FinancialPeriodResource($period));
    }

    public function store(StoreFinancialPeriodRequest $request): JsonResponse
    {
        $period = $this->periodService->createPeriod($request->user()->id, $request->validated());

        return $this->createdResponse(new FinancialPeriodResource($period), 'Periode keuangan dibuat.');
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $period = $this->periodService->getPeriod($request->user()->id, $id);

        return $this->successResponse(new FinancialPeriodResource($period));
    }

    public function close(Request $request, int $id): JsonResponse
    {
        $period = $this->periodService->closePeriod($request->user()->id, $id);

        return $this->successResponse(new FinancialPeriodResource($period), 'Periode keuangan ditutup.');
    }
}
