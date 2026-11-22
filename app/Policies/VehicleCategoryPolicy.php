<?php

namespace App\Policies;

use App\Models\User;
use App\Models\VehicleCategory;

class VehicleCategoryPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin() || $user->isStaff();
    }

    public function view(User $user, VehicleCategory $category): bool
    {
        return $user->isAdmin() || $user->isStaff();
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isStaff();
    }

    public function update(User $user, VehicleCategory $category): bool
    {
        return $user->isAdmin() || $user->isStaff();
    }

    public function delete(User $user, VehicleCategory $category): bool
    {
        return $user->isAdmin();
    }
}
