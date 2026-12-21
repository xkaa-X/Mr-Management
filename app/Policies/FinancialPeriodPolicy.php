<?php

namespace App\Policies;

use App\Models\FinancialPeriod;
use App\Models\User;

class FinancialPeriodPolicy
{
    public function view(User $user, FinancialPeriod $period): bool
    {
        return $period->user_id === $user->id;
    }

    public function update(User $user, FinancialPeriod $period): bool
    {
        return $period->user_id === $user->id;
    }
}
