<?php

namespace App\Policies;

use App\Models\Rental;
use App\Models\User;

class RentalPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Rental $rental): bool
    {
        return $user->isAdmin() || $user->isStaff() || ($user->isPartner() && $user->partner_id === $rental->vehicle?->partner_id);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Rental $rental): bool
    {
        return $user->isAdmin() || $user->isStaff() || ($user->isPartner() && $user->partner_id === $rental->vehicle?->partner_id);
    }

    public function delete(User $user, Rental $rental): bool
    {
        return $user->isAdmin();
    }
}
