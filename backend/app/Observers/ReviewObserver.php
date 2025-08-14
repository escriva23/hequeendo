<?php

namespace App\Observers;

use App\Models\Review;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ReviewObserver
{
    /**
     * Handle the Review "created" event.
     *
     * @param  \App\Models\Review  $review
     * @return void
     */
    public function created(Review $review)
    {
        $this->updateProviderRatingStats($review->provider_profile_id);
    }

    /**
     * Handle the Review "updated" event.
     *
     * @param  \App\Models\Review  $review
     * @return void
     */
    public function updated(Review $review)
    {
        // If the rating was changed, recalculate the provider's stats
        if ($review->wasChanged('rating')) {
            $this->updateProviderRatingStats($review->provider_profile_id);
        }
    }

    /**
     * Handle the Review "deleted" event.
     *
     * @param  \App\Models\Review  $review
     * @return void
     */
    public function deleted(Review $review)
    {
        $this->updateProviderRatingStats($review->provider_profile_id);
    }

    /**
     * Update the provider's average rating and review count.
     *
     * @param  int  $providerProfileId
     * @return void
     */
    private function updateProviderRatingStats($providerProfileId)
    {
        try {
            // Use a database transaction to ensure consistency
            DB::transaction(function () use ($providerProfileId) {
                // Get fresh statistics from the reviews table
                $stats = Review::where('provider_profile_id', $providerProfileId)
                    ->selectRaw('
                        COUNT(*) as review_count,
                        AVG(rating) as average_rating
                    ')
                    ->first();

                // Update the provider profile with the new statistics
                DB::table('provider_profiles')
                    ->where('id', $providerProfileId)
                    ->update([
                        'review_count' => $stats->review_count ?? 0,
                        'average_rating' => $stats->average_rating ? round($stats->average_rating, 1) : 0,
                        'updated_at' => now(),
                    ]);
            });

            Log::info('Provider rating statistics updated', [
                'provider_profile_id' => $providerProfileId,
            ]);

        } catch (\Exception $e) {
            // Log the error but don't throw it to prevent the review creation from failing
            Log::error('Failed to update provider rating statistics', [
                'provider_profile_id' => $providerProfileId,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
        }
    }
}




