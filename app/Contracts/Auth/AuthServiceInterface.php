<?php

namespace App\Contracts\Auth;

use App\Models\User;

interface AuthServiceInterface
{
    /**
     * @return array{user: User, token: string}
     */
    public function register(array $data): array;

    /**
     * @return array{user: User, token: string}
     */
    public function login(array $credentials): array;

    public function logout(User $user, bool $allDevices = false): void;
}
