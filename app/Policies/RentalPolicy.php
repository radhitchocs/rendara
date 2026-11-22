<?php

namespace App\Policies;

use App\Models\Rental;
use App\Models\User;

class RentalPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isStaff();
    }

    public function view(User $user, Rental $rental): bool
    {
        return $user->isAdmin() || $user->isStaff();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isStaff();
    }

    public function update(User $user, Rental $rental): bool
    {
        return $user->isAdmin() || $user->isStaff();
    }

    public function delete(User $user, Rental $rental): bool
    {
        return $user->isAdmin();
    }
}
