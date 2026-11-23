<?php

namespace App\Policies;

use App\Models\Maintenance;
use App\Models\User;

class MaintenancePolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Maintenance $maintenance): bool
    {
        return $user->isAdmin() || $user->isStaff() || ($user->isPartner() && $user->partner_id === $maintenance->vehicle?->partner_id);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Maintenance $maintenance): bool
    {
        return $user->isAdmin() || $user->isStaff() || ($user->isPartner() && $user->partner_id === $maintenance->vehicle?->partner_id);
    }

    public function delete(User $user, Maintenance $maintenance): bool
    {
        return $user->isAdmin() || ($user->isPartner() && $user->partner_id === $maintenance->vehicle?->partner_id);
    }
}
