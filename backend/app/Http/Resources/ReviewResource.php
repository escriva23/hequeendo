<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReviewResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array<string, mixed>
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'rating' => $this->rating,
            'comment' => $this->comment,
            'created_at' => $this->created_at->toISOString(),
            'updated_at' => $this->updated_at->toISOString(),

            // Customer information (defensive loading)
            'customer' => $this->whenLoaded('user', function () {
                return [
                    'id' => $this->user->id,
                    'name' => $this->user->name,
                    'email' => $this->when(
                        isset($this->user->email),
                        $this->user->email
                    ),
                ];
            }),

            // Booking information (defensive loading)
            'booking' => $this->whenLoaded('booking', function () {
                return [
                    'id' => $this->booking->id,
                    'booking_time' => $this->booking->booking_time->toISOString(),
                    'status' => $this->booking->status,
                    'price' => $this->booking->price,
                    'notes' => $this->booking->notes,
                    
                    // Service information (nested defensive loading)
                    'service' => $this->when(
                        $this->booking && $this->booking->relationLoaded('service'),
                        function () {
                            return [
                                'id' => $this->booking->service->id,
                                'name' => $this->booking->service->name,
                                'description' => $this->booking->service->description,
                                'price' => $this->booking->service->price,
                                'price_type' => $this->booking->service->price_type,
                                
                                // Service category (deeply nested defensive loading)
                                'category' => $this->when(
                                    $this->booking->service && 
                                    $this->booking->service->relationLoaded('serviceCategory'),
                                    function () {
                                        return [
                                            'id' => $this->booking->service->serviceCategory->id,
                                            'name' => $this->booking->service->serviceCategory->name,
                                            'slug' => $this->booking->service->serviceCategory->slug,
                                        ];
                                    }
                                ),
                            ];
                        }
                    ),
                ];
            }),

            // Provider information (defensive loading)
            'provider' => $this->whenLoaded('providerProfile', function () {
                return [
                    'id' => $this->providerProfile->id,
                    'business_name' => $this->providerProfile->business_name,
                    'business_email' => $this->providerProfile->business_email,
                    'phone_number' => $this->providerProfile->phone_number,
                    'business_description' => $this->providerProfile->business_description,
                    'years_of_experience' => $this->providerProfile->years_of_experience,
                    'average_rating' => $this->providerProfile->average_rating,
                    'review_count' => $this->providerProfile->review_count,
                    
                    // Provider user information (nested defensive loading)
                    'provider_name' => $this->when(
                        $this->providerProfile && 
                        $this->providerProfile->relationLoaded('user') && 
                        $this->providerProfile->user,
                        $this->providerProfile->user->name
                    ),
                    
                    // Service areas (if loaded)
                    'service_areas' => $this->when(
                        $this->providerProfile && 
                        $this->providerProfile->relationLoaded('neighborhoods'),
                        function () {
                            return $this->providerProfile->neighborhoods->map(function ($neighborhood) {
                                return [
                                    'id' => $neighborhood->id,
                                    'name' => $neighborhood->name,
                                ];
                            });
                        }
                    ),
                ];
            }),

            // Review statistics context
            'review_context' => [
                'is_first_review' => $this->when(
                    $this->relationLoaded('providerProfile'),
                    $this->providerProfile && $this->providerProfile->review_count <= 1
                ),
                'provider_rating_after_review' => $this->when(
                    $this->relationLoaded('providerProfile'),
                    $this->providerProfile ? $this->providerProfile->average_rating : null
                ),
            ],
        ];
    }

    /**
     * Get additional data that should be returned with the resource array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array<string, mixed>
     */
    public function with($request)
    {
        return [
            'meta' => [
                'review_submitted' => true,
                'can_edit_review' => $this->created_at->diffInHours(now()) < 24, // 24-hour edit window
                'rating_scale' => [
                    'min' => 1,
                    'max' => 5,
                    'description' => '1 = Poor, 2 = Fair, 3 = Good, 4 = Very Good, 5 = Excellent'
                ],
            ],
        ];
    }
}