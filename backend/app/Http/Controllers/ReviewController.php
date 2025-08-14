<?php

namespace App\Http\Controllers;

use App\Http\Requests\Review\StoreRequest;
use App\Http\Resources\ReviewResource;
use App\Models\Booking;
use App\Models\Review;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class ReviewController extends Controller
{
    /**
     * Store a newly created review for a booking.
     *
     * @param  \App\Http\Requests\Review\StoreRequest  $request
     * @param  \App\Models\Booking  $booking
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(StoreRequest $request, Booking $booking): JsonResponse
    {
        try {
            // Authorize the create action using the ReviewPolicy
            $this->authorize('create', [Review::class, $booking]);

            // Load necessary relationships for the booking to ensure data availability
            $booking->load([
                'service:id,name,description,price,price_type,service_category_id',
                'service.serviceCategory:id,name,slug',
                'providerProfile:id,user_id,business_name,business_email,phone_number,business_description,years_of_experience,average_rating,review_count'
            ]);

            // Create the review
            $review = Review::create([
                'booking_id' => $booking->id,
                'user_id' => auth()->id(),
                'provider_profile_id' => $booking->provider_profile_id,
                'rating' => $request->rating,
                'comment' => $request->comment,
            ]);

            // Load all necessary relationships with proper foreign keys for the response
            $review->load([
                'user:id,name,email',
                'booking:id,booking_time,status,price,notes,service_id',
                'booking.service:id,name,description,price,price_type,service_category_id',
                'booking.service.serviceCategory:id,name,slug',
                'providerProfile:id,user_id,business_name,business_email,phone_number,business_description,years_of_experience,average_rating,review_count',
                'providerProfile.user:id,name',
                'providerProfile.neighborhoods:id,name', // Optional: load service areas
            ]);

            Log::info('Review created successfully', [
                'review_id' => $review->id,
                'booking_id' => $booking->id,
                'user_id' => auth()->id(),
                'provider_profile_id' => $booking->provider_profile_id,
                'rating' => $request->rating,
            ]);

            // Return the review using the API Resource
            return (new ReviewResource($review))
                ->additional([
                    'message' => 'Review submitted successfully',
                ])
                ->response()
                ->setStatusCode(201);

        } catch (\Illuminate\Auth\Access\AuthorizationException $e) {
            Log::warning('Review creation unauthorized', [
                'user_id' => auth()->id(),
                'booking_id' => $booking->id,
                'reason' => $e->getMessage(),
            ]);

            return response()->json([
                'message' => 'You are not authorized to review this booking.',
                'errors' => [
                    'authorization' => [
                        'This booking cannot be reviewed. It may not be completed, already reviewed, or not belong to you.'
                    ]
                ]
            ], 403);

        } catch (\Exception $e) {
            Log::error('Review creation failed', [
                'user_id' => auth()->id(),
                'booking_id' => $booking->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => 'An error occurred while submitting your review. Please try again.',
            ], 500);
        }
    }
}



