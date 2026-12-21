<?php

namespace App\Http\Controllers\Api\Budget;

use App\Contracts\Budget\BudgetServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\Budget\ApplyBudgetSimulationRequest;
use App\Http\Requests\Budget\SimulateBudgetRequest;
use App\Http\Requests\Budget\StoreBudgetAllocationRequest;
use App\Http\Requests\Budget\StoreBudgetCategoryRequest;
use App\Http\Requests\Budget\UpdateBudgetAllocationRequest;
use App\Http\Resources\Budget\BudgetAllocationResource;
use App\Http\Resources\Budget\BudgetCategoryResource;
use App\Traits\Common\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BudgetController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly BudgetServiceInterface $budgetService,
    ) {}

    public function categories(Request $request): JsonResponse
    {
        $categories = $this->budgetService->listCategories($request->user()->id);

        return $this->successResponse(BudgetCategoryResource::collection($categories));
    }

    public function storeCategory(StoreBudgetCategoryRequest $request): JsonResponse
    {
        $category = $this->budgetService->createCategory($request->user()->id, $request->validated());

        return $this->createdResponse(new BudgetCategoryResource($category), 'Kategori anggaran dibuat.');
    }

    public function index(Request $request): JsonResponse
    {
        $periodId = $request->filled('period_id') ? $request->integer('period_id') : null;
        $result = $this->budgetService->listAllocations($request->user()->id, $periodId);

        return $this->successResponse([
            'period_id' => $result['period']->id,
            'total_income' => $result['total_income'],
            'total_allocated' => $result['total_allocated'],
            'unallocated_income' => $result['unallocated_income'],
            'allocations' => BudgetAllocationResource::collection($result['allocations']),
        ]);
    }

    public function store(StoreBudgetAllocationRequest $request): JsonResponse
    {
        $allocation = $this->budgetService->createAllocation($request->user()->id, $request->validated());

        return $this->createdResponse(new BudgetAllocationResource($allocation), 'Alokasi anggaran disimpan.');
    }

    public function update(UpdateBudgetAllocationRequest $request, int $id): JsonResponse
    {
        $allocation = $this->budgetService->updateAllocation($request->user()->id, $id, $request->validated());

        return $this->successResponse(new BudgetAllocationResource($allocation), 'Alokasi anggaran diperbarui.');
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $this->budgetService->deleteAllocation($request->user()->id, $id);

        return $this->successResponse(null, 'Alokasi anggaran dihapus.');
    }

    public function simulate(SimulateBudgetRequest $request): JsonResponse
    {
        $result = $this->budgetService->simulate($request->user()->id, $request->validated());

        return $this->successResponse($result, 'Simulasi anggaran dihitung.');
    }

    public function applySimulation(ApplyBudgetSimulationRequest $request): JsonResponse
    {
        $result = $this->budgetService->applySimulation($request->user()->id, $request->validated());

        return $this->successResponse([
            'period_id' => $result['period_id'],
            'total_income' => $result['total_income'],
            'total_allocated' => $result['total_allocated'],
            'unallocated_income' => $result['unallocated_income'],
            'allocations' => BudgetAllocationResource::collection($result['allocations']),
        ], 'Simulasi anggaran diterapkan ke periode.');
    }
}
