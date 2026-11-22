<?php

namespace App\Policies;

use App\Models\User;

class UserPolicy
{
    /**
     * Only Admin can manage users (view, create, update, delete).
     */
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, User $model): bool
    {
        return $user->isAdmin();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, User $model): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, User $model): bool
    {
        // Cannot delete self
        return $user->isAdmin() && $user->id !== $model->id;
    }
}
