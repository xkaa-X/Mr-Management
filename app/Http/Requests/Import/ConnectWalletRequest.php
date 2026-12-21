<?php

namespace App\Http\Requests\Import;

use Illuminate\Foundation\Http\FormRequest;

class ConnectWalletRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'financial_account_id' => ['required', 'integer', 'min:1'],
            'provider' => ['sometimes', 'string', 'in:mock_wallet,bri_sandbox'],
            'external_account_ref' => ['required', 'string', 'min:3', 'max:191'],
        ];
    }
}
