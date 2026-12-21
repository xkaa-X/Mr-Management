<?php

namespace App\Http\Controllers\Api\Dashboard;

use App\Contracts\Dashboard\DashboardServiceInterface;
use App\Http\Controllers\Controller;
use App\Traits\Common\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly DashboardServiceInterface $dashboardService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $periodId = $request->filled('period_id') ? $request->integer('period_id') : null;
        $summary = $this->dashboardService->getSummary($request->user()->id, $periodId);

        return $this->successResponse($summary);
    }
}
