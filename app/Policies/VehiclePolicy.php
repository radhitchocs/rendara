<?php

namespace App\Policies;

use App\Models\User;
use App\Models\Vehicle;

class VehiclePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Vehicle $vehicle): bool
    {
        return $user->isAdmin() || $user->isStaff() || ($user->isPartner() && $user->partner_id === $vehicle->partner_id);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Vehicle $vehicle): bool
    {
        return $user->isAdmin() || $user->isStaff() || ($user->isPartner() && $user->partner_id === $vehicle->partner_id);
    }

    public function delete(User $user, Vehicle $vehicle): bool
    {
        return $user->isAdmin();
    }
}
