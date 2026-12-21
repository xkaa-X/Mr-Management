<?php

namespace App\Traits\Common;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;

trait AuthorizesUserOwnershipTrait
{
    /**
     * Ensure the given model belongs to the specified user ID.
     *
     * @throws AuthorizationException
     */
    protected function ensureOwnedBy(Model $model, int $userId, string $message = 'Anda tidak memiliki akses ke resource ini.'): void
    {
        if ((int) $model->getAttribute('user_id') !== $userId) {
            throw new AuthorizationException($message);
        }
    }
}
