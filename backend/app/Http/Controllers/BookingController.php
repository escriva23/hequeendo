<?php

namespace App\Http\Controllers;

use App\Http\Requests\Booking\StoreRequest;
use App\Http\Resources\BookingResource;
use App\Models\Booking;
use App\Models\Service;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class BookingController extends Controller
{
    /**
     * Store a newly created booking.
     *
     * @param  \App\Http\Requests\Booking\StoreRequest  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function store(StoreRequest $request): JsonResponse
    {
        // Authorize the create action
        $this->authorize('create', Booking::class);

        // Find the service with provider profile
        $service = Service::with('providerProfile')->findOrFail($request->service_id);

        // Check service availability
        if ($service->status !== 'active') {
            return response()->json([
                'message' => 'This service is currently not available for booking.',
                'service_status' => $service->status,
            ], 422);
        }

        try {
            // Create the booking
            $booking = Booking::create([
                'user_id' => auth()->id(),
                'provider_profile_id' => $service->provider_profile_id,
                'service_id' => $service->id,
                'booking_time' => $request->booking_time,
                'price' => $service->price,
                'notes' => $request->notes,
                'status' => 'pending',
            ]);

            // Load all necessary relationships with proper foreign keys
            $booking->load([
                'user:id,name,email',
                'service:id,name,description,price,price_type,service_category_id',
                'service.serviceCategory:id,name,slug',
                'providerProfile:id,user_id,business_name,business_email,phone_number,business_description,years_of_experience,average_rating,review_count',
                'providerProfile.user:id,name',
            ]);

            Log::info('Booking created successfully', [
                'booking_id' => $booking->id,
                'user_id' => auth()->id(),
                'service_id' => $service->id,
                'provider_profile_id' => $service->provider_profile_id,
            ]);

            // Return the booking using the API Resource
            return (new BookingResource($booking))
                ->additional([
                    'message' => 'Booking created successfully',
                ])
                ->response()
                ->setStatusCode(201);

        } catch (\Exception $e) {
            Log::error('Booking creation failed', [
                'user_id' => auth()->id(),
                'service_id' => $request->service_id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json([
                'message' => 'An error occurred while creating the booking. Please try again.',
            ], 500);
        }
    }
}