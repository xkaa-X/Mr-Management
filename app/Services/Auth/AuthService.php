<?php

namespace App\Services\Auth;

use App\Contracts\Auth\AuthServiceInterface;
use App\Contracts\FinancialPeriod\FinancialPeriodServiceInterface;
use App\Contracts\FinancialProfile\FinancialProfileRepositoryInterface;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthService implements AuthServiceInterface
{
    public function __construct(
        private readonly FinancialProfileRepositoryInterface $profileRepository,
        private readonly FinancialPeriodServiceInterface $periodService,
    ) {}

    public function register(array $data): array
    {
        return DB::transaction(function () use ($data): array {
            $user = User::create([
                'name' => $data['name'],
                'email' => strtolower(trim($data['email'])),
                'password' => $data['password'],
            ]);

            $this->profileRepository->findOrCreateForUser($user->id);

            if (isset($data['payday_day']) || isset($data['currency_code']) || isset($data['default_monthly_income'])) {
                $this->profileRepository->updateForUser($user->id, array_filter([
                    'payday_day' => $data['payday_day'] ?? null,
                    'currency_code' => $data['currency_code'] ?? null,
                    'default_monthly_income' => $data['default_monthly_income'] ?? null,
                ], fn ($v) => $v !== null));
            }

            $this->periodService->getOrCreateActivePeriod($user->id);

            $token = $user->createToken('auth_token')->plainTextToken;

            return [
                'user' => $user->load('financialProfile'),
                'token' => $token,
            ];
        });
    }

    public function login(array $credentials): array
    {
        $user = User::where('email', strtolower(trim($credentials['email'])))->first();

        if (! $user || ! Hash::check($credentials['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => ['Email atau password salah.'],
            ]);
        }

        $token = $user->createToken($credentials['device_name'] ?? 'auth_token')->plainTextToken;

        return [
            'user' => $user->load('financialProfile'),
            'token' => $token,
        ];
    }

    public function logout(User $user, bool $allDevices = false): void
    {
        if ($allDevices) {
            $user->tokens()->delete();

            return;
        }

        $user->currentAccessToken()?->delete();
    }
}
