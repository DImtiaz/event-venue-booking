<?php

namespace App\Policies;

use App\Enums\BookingStatus;
use App\Models\Booking;
use App\Models\User;

class BookingPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Booking $booking): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    /** Only bookings still holding their slot can be edited. */
    public function update(User $user, Booking $booking): bool
    {
        return $booking->status->holdsSlot();
    }

    /** Managers and admins move bookings through their life cycle. */
    public function changeStatus(User $user, Booking $booking): bool
    {
        return $booking->status !== BookingStatus::Cancelled;
    }

    public function delete(User $user, Booking $booking): bool
    {
        return $user->isAdmin();
    }
}
