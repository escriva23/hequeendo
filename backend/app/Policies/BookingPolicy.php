<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class BookingPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can create bookings.
     */
    public function create(User $user): bool
    {
        // Only customers can create bookings
        return $user->role === 'customer';
    }

    /**
     * Determine whether the user can view the booking.
     */
    public function view(User $user, Booking $booking): bool
    {
        // Users can only view their own bookings
        return $user->id === $booking->user_id;
    }

    /**
     * Determine whether the user can view any bookings.
     */
    public function viewAny(User $user): bool
    {
        // Only customers can view bookings (their own)
        return $user->role === 'customer';
    }

    /**
     * Determine whether the user can update the booking.
     */
    public function update(User $user, Booking $booking): bool
    {
        // Users can only update their own bookings
        return $user->id === $booking->user_id;
    }

    /**
     * Determine whether the user can delete the booking.
     */
    public function delete(User $user, Booking $booking): bool
    {
        // Users can only delete their own bookings
        return $user->id === $booking->user_id;
    }

    /**
     * Determine whether the user can pay for the booking.
     */
    public function pay(User $user, Booking $booking): bool
    {
        // Users can only pay for their own bookings
        return $user->id === $booking->user_id;
    }
}
