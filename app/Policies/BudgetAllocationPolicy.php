<?php

namespace App\Policies;

use App\Models\BudgetAllocation;
use App\Models\User;

class BudgetAllocationPolicy
{
    public function view(User $user, BudgetAllocation $allocation): bool
    {
        return $allocation->user_id === $user->id;
    }

    public function update(User $user, BudgetAllocation $allocation): bool
    {
        return $allocation->user_id === $user->id;
    }

    public function delete(User $user, BudgetAllocation $allocation): bool
    {
        return $allocation->user_id === $user->id;
    }
}
