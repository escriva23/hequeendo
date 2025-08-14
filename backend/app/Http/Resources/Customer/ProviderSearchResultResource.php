<?php

namespace App\Http\Resources\Customer;

use Illuminate\Http\Resources\Json\JsonResource;

class ProviderSearchResultResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return array
     */
    public function toArray($request)
    {
        return [
            'id' => $this->id,
            'business_name' => $this->business_name,
            'business_description' => $this->business_description,
            'business_email' => $this->business_email,
            'phone_number' => $this->phone_number,
            'years_of_experience' => $this->years_of_experience,
            'provider_name' => $this->user ? $this->user->name : null,
            'service_areas' => $this->neighborhoods->map(function ($neighborhood) {
                return [
                    'id' => $neighborhood->id,
                    'name' => $neighborhood->name,
                ];
            }),
            'services' => $this->services->map(function ($service) {
                return [
                    'id' => $service->id,
                    'name' => $service->name,
                    'description' => $service->description,
                    'price' => $service->price,
                    'price_type' => $service->price_type,
                    'status' => $service->status,
                    'category' => [
                        'id' => $service->serviceCategory->id,
                        'name' => $service->serviceCategory->name,
                        'slug' => $service->serviceCategory->slug,
                    ],
                ];
            }),
        ];
    }
}




