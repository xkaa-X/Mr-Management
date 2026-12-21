<?php

namespace App\Http\Controllers\Api\RecurringExpense;

use App\Contracts\RecurringExpense\RecurringExpenseServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\RecurringExpense\PayScheduledExpenseRequest;
use App\Http\Requests\RecurringExpense\StoreRecurringTemplateRequest;
use App\Http\Requests\RecurringExpense\UpdateRecurringTemplateRequest;
use App\Http\Resources\RecurringExpense\RecurringExpenseTemplateResource;
use App\Http\Resources\RecurringExpense\ScheduledExpenseResource;
use App\Traits\Common\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RecurringExpenseController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly RecurringExpenseServiceInterface $recurringService,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $templates = $this->recurringService->listTemplates($request->user()->id);

        return $this->successResponse(RecurringExpenseTemplateResource::collection($templates));
    }

    public function store(StoreRecurringTemplateRequest $request): JsonResponse
    {
        $template = $this->recurringService->createTemplate($request->user()->id, $request->validated());

        return $this->createdResponse(new RecurringExpenseTemplateResource($template), 'Template tagihan rutin dibuat.');
    }

    public function update(UpdateRecurringTemplateRequest $request, int $id): JsonResponse
    {
        $template = $this->recurringService->updateTemplate($request->user()->id, $id, $request->validated());

        return $this->successResponse(new RecurringExpenseTemplateResource($template), 'Template tagihan diperbarui.');
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $this->recurringService->deleteTemplate($request->user()->id, $id);

        return $this->successResponse(null, 'Template tagihan dihapus.');
    }

    public function scheduled(Request $request): JsonResponse
    {
        $periodId = $request->filled('period_id') ? $request->integer('period_id') : null;
        $items = $this->recurringService->listScheduled($request->user()->id, $periodId);

        return $this->successResponse(ScheduledExpenseResource::collection($items));
    }

    public function generate(Request $request): JsonResponse
    {
        $periodId = $request->filled('period_id') ? $request->integer('period_id') : null;
        $count = $this->recurringService->generateForPeriod($request->user()->id, $periodId);

        return $this->successResponse(['generated_count' => $count], 'Jadwal tagihan periode berhasil digenerate.');
    }

    public function pay(PayScheduledExpenseRequest $request, int $scheduledId): JsonResponse
    {
        $scheduled = $this->recurringService->payScheduled($request->user()->id, $scheduledId, $request->validated());

        return $this->successResponse(new ScheduledExpenseResource($scheduled), 'Tagihan dibayar dan transaksi dicatat.');
    }

    public function cancel(Request $request, int $scheduledId): JsonResponse
    {
        $scheduled = $this->recurringService->cancelScheduled($request->user()->id, $scheduledId);

        return $this->successResponse(new ScheduledExpenseResource($scheduled), 'Tagihan terjadwal dibatalkan.');
    }
}
