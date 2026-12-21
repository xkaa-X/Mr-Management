<?php

namespace App\Http\Controllers\Api\Import;

use App\Contracts\Import\CsvImportServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\Import\PreviewCsvRequest;
use App\Http\Requests\Import\UploadCsvRequest;
use App\Http\Resources\Import\ImportBatchResource;
use App\Traits\Common\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ImportController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly CsvImportServiceInterface $csvImportService,
    ) {}

    public function preview(PreviewCsvRequest $request): JsonResponse
    {
        $result = $this->csvImportService->preview($request->user()->id, $request->file('file'));

        return $this->successResponse($result, 'Preview CSV berhasil.');
    }

    public function uploadCsv(UploadCsvRequest $request): JsonResponse
    {
        $batch = $this->csvImportService->dispatchImport(
            $request->user()->id,
            $request->file('file'),
            $request->integer('financial_account_id')
        );

        return $this->createdResponse(new ImportBatchResource($batch), 'Import CSV dijadwalkan.');
    }

    public function show(Request $request, int $id): JsonResponse
    {
        $batch = $this->csvImportService->getBatchStatus($request->user()->id, $id);

        return $this->successResponse(new ImportBatchResource($batch));
    }
}
