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
        return true;
    }

    /** Admins can correct any payment; staff only one they took today. */
    public function update(User $user, Payment $payment): bool
    {
        return $user->isAdmin()
            || ($payment->received_by === $user->id && $payment->created_at?->isToday());
    }

    public function delete(User $user, Payment $payment): bool
    {
        return $user->isAdmin();
    }
}
