<?php

namespace App\Policies;

use App\Models\Customer;
use App\Models\User;

class CustomerPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Customer $customer): bool
    {
        if ($user->isAdmin() || $user->isStaff()) {
            return true;
        }

        if ($user->isPartner()) {
            return $customer->rentals()->whereHas('vehicle', fn ($q) => $q->where('partner_id', $user->partner_id))->exists();
        }

        return false;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin() || $user->isStaff();
    }

    public function update(User $user, Customer $customer): bool
    {
        return $user->isAdmin() || $user->isStaff();
    }

    public function delete(User $user, Customer $customer): bool
    {
        return $user->isAdmin();
    }
}
