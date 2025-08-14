<?php

namespace App\Policies;

use App\Models\Booking;
use App\Models\Review;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class ReviewPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can create a review for a booking.
     *
     * @param  \App\Models\User  $user
     * @param  \App\Models\Booking  $booking
     * @return bool
     */
    public function create(User $user, Booking $booking): bool
    {
        // Check if the authenticated user owns the booking
        if ($user->id !== $booking->user_id) {
            return false;
        }

        // Check if the booking status is completed
        if ($booking->status !== 'completed') {
            return false;
        }

        // Check if the booking doesn't already have a review
        if ($booking->review !== null) {
            return false;
        }

        return true;
    }

    /**
     * Determine whether the user can view the review.
     *
     * @param  \App\Models\User  $user
     * @param  \App\Models\Review  $review
     * @return bool
     */
    public function view(User $user, Review $review): bool
    {
        // Reviews are generally public, but we can add restrictions here if needed
        return true;
    }

    /**
     * Determine whether the user can view any reviews.
     *
     * @param  \App\Models\User  $user
     * @return bool
     */
    public function viewAny(User $user): bool
    {
        // Reviews are generally public
        return true;
    }

    /**
     * Determine whether the user can update the review.
     *
     * @param  \App\Models\User  $user
     * @param  \App\Models\Review  $review
     * @return bool
     */
    public function update(User $user, Review $review): bool
    {
        // Users can only update their own reviews
        return $user->id === $review->user_id;
    }

    /**
     * Determine whether the user can delete the review.
     *
     * @param  \App\Models\User  $user
     * @param  \App\Models\Review  $review
     * @return bool
     */
    public function delete(User $user, Review $review): bool
    {
        // Users can only delete their own reviews, or admins can delete any review
        return $user->id === $review->user_id || $user->isAdmin();
    }
}




