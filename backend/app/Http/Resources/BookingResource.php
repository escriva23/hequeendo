<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class BookingResource extends JsonResource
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
            'booking_time' => $this->booking_time->toISOString(),
            'status' => $this->status,
            'price' => $this->price,
            'notes' => $this->notes,
            'created_at' => $this->created_at->toISOString(),
            'updated_at' => $this->updated_at->toISOString(),

            // Customer information (defensive loading)
            'customer' => $this->whenLoaded('user', function () {
                return [
                    'id' => $this->user->id,
                    'name' => $this->user->name,
                    'email' => $this->user->email,
                ];
            }),

            // Service information (defensive loading)
            'service' => $this->whenLoaded('service', function () {
                return [
                    'id' => $this->service->id,
                    'name' => $this->service->name,
                    'description' => $this->service->description,
                    'price' => $this->service->price,
                    'price_type' => $this->service->price_type,
                    
                    // Service category (nested defensive loading)
                    'category' => $this->when(
                        $this->service && $this->service->relationLoaded('serviceCategory'),
                        function () {
                            return [
                                'id' => $this->service->serviceCategory->id,
                                'name' => $this->service->serviceCategory->name,
                                'slug' => $this->service->serviceCategory->slug,
                            ];
                        }
                    ),
                ];
            }),

            // Provider information (defensive loading with nested relationships)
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
                    
                    // Provider user (nested defensive loading)
                    'provider_name' => $this->when(
                        $this->providerProfile && 
                        $this->providerProfile->relationLoaded('user') && 
                        $this->providerProfile->user,
                        $this->providerProfile->user->name
                    ),
                ];
            }),

            // Payment information (if transactions are loaded)
            'payment_status' => $this->when(
                $this->relationLoaded('transactions'),
                function () {
                    $latestTransaction = $this->transactions
                        ->where('type', 'payment')
                        ->sortByDesc('created_at')
                        ->first();
                    
                    return $latestTransaction ? $latestTransaction->status : 'pending';
                }
            ),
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
                'booking_created' => true,
                'can_pay' => $this->status === 'pending',
                'can_review' => $this->status === 'completed' && !$this->relationLoaded('review'),
            ],
        ];
    }
}