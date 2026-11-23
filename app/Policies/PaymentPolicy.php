<?php

namespace App\Policies;

use App\Models\Payment;
use App\Models\User;

class PaymentPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Payment $payment): bool
    {
        return $user->isAdmin() || $user->isStaff() || ($user->isPartner() && $user->partner_id === $payment->rental?->vehicle?->partner_id);
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Payment $payment): bool
    {
        return $user->isAdmin() || $user->isStaff() || ($user->isPartner() && $user->partner_id === $payment->rental?->vehicle?->partner_id);
    }

    public function verify(User $user, Payment $payment): bool
    {
        return $this->update($user, $payment);
    }

    public function delete(User $user, Payment $payment): bool
    {
        return $user->isAdmin();
    }
}
