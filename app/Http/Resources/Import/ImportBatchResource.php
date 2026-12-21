<?php

namespace App\Http\Resources\Import;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ImportBatchResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'financial_account_id' => $this->financial_account_id,
            'account_connection_id' => $this->account_connection_id,
            'file_name' => $this->file_name,
            'status' => $this->status,
            'total_rows' => (int) $this->total_rows,
            'imported_rows' => (int) $this->imported_rows,
            'rejected_rows' => (int) $this->rejected_rows,
            'error_summary' => $this->error_summary,
            'completed_at' => $this->completed_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
