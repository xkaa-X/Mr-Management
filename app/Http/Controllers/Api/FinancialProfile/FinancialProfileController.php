<?php

namespace App\Http\Controllers\Api\FinancialProfile;

use App\Contracts\FinancialProfile\FinancialProfileServiceInterface;
use App\Http\Controllers\Controller;
use App\Http\Requests\FinancialProfile\UpdateFinancialProfileRequest;
use App\Http\Resources\FinancialProfile\FinancialProfileResource;
use App\Traits\Common\ApiResponseTrait;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class FinancialProfileController extends Controller
{
    use ApiResponseTrait;

    public function __construct(
        private readonly FinancialProfileServiceInterface $profileService,
    ) {}

    public function show(Request $request): JsonResponse
    {
        $profile = $this->profileService->getProfile($request->user()->id);

        return $this->successResponse(new FinancialProfileResource($profile));
    }

    public function update(UpdateFinancialProfileRequest $request): JsonResponse
    {
        $profile = $this->profileService->updateProfile($request->user()->id, $request->validated());

        return $this->successResponse(new FinancialProfileResource($profile), 'Profil keuangan diperbarui.');
    }
}
