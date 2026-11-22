<?php

namespace App\Policies;

use App\Models\Driver;
use App\Models\User;

class DriverPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isStaff();
    }

    public function view(User $user, Driver $driver): bool
    {
        return $user->isAdmin() || $user->isStaff();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isStaff();
    }

    public function update(User $user, Driver $driver): bool
    {
        return $user->isAdmin() || $user->isStaff();
    }

    public function delete(User $user, Driver $driver): bool
    {
        return $user->isAdmin();
    }
}
