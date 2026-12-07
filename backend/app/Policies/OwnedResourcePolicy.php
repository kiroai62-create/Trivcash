<?php

namespace App\Policies;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;

/**
 * Applies to every customer-owned record (cards, balances, goals, comparisons,
 * tickets, exports, subscriptions, payments, ...). Only the owner may see or
 * change it. Admin access to customer data goes through the admin panel's own
 * permission checks, never through this policy.
 */
class OwnedResourcePolicy
{
    public function view(User $user, Model $model): bool
    {
        return $this->owns($user, $model);
    }

    public function update(User $user, Model $model): bool
    {
        return $this->owns($user, $model);
    }

    public function delete(User $user, Model $model): bool
    {
        return $this->owns($user, $model);
    }

    public function download(User $user, Model $model): bool
    {
        return $this->owns($user, $model);
    }

    private function owns(User $user, Model $model): bool
    {
        $ownerId = $model->getAttribute('user_id');

        return $ownerId !== null && (int) $ownerId === (int) $user->getKey();
    }
}
