<?php

namespace Database\Factories;

use App\Models\ProviderProfile;
use App\Models\ServiceCategory;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Service>
 */
class ServiceFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition()
    {
        $serviceNames = [
            'Emergency Plumbing Repair', 'House Cleaning Service', 'Garden Maintenance',
            'Electrical Installation', 'Home Painting', 'Carpet Cleaning',
            'Appliance Repair', 'Pest Control Service', 'Window Cleaning',
            'Furniture Assembly', 'Lock Installation', 'Tile Installation',
            'Kitchen Deep Clean', 'Bathroom Renovation', 'Gutter Cleaning',
            'Solar Panel Installation', 'Security System Setup', 'Pool Maintenance',
            'Lawn Mowing', 'Interior Design Consultation'
        ];

        $serviceDescriptions = [
            'Professional and reliable service with experienced technicians.',
            'Quick response time and quality workmanship guaranteed.',
            'Affordable rates with transparent pricing and no hidden fees.',
            'Licensed professionals using high-quality materials and tools.',
            'Same-day service available for emergency situations.',
            'Comprehensive service with cleanup included in the price.',
            'Eco-friendly products and sustainable practices.',
            'Insured service with satisfaction guarantee.',
            'Free consultation and detailed quotation provided.',
            'Experienced team with excellent customer reviews.'
        ];

        return [
            'provider_profile_id' => ProviderProfile::factory(),
            'service_category_id' => fake()->numberBetween(1, 10), // Assuming 10 categories exist
            'name' => fake()->randomElement($serviceNames),
            'description' => fake()->randomElement($serviceDescriptions) . ' ' . fake()->sentence(),
            'price' => fake()->randomFloat(2, 500, 15000), // KES 500 to 15,000
            'price_type' => fake()->randomElement(['fixed', 'per_hour']),
            'status' => fake()->randomElement(['active', 'inactive']),
        ];
    }

    /**
     * Create an active service.
     */
    public function active()
    {
        return $this->state([
            'status' => 'active',
        ]);
    }

    /**
     * Create an inactive service.
     */
    public function inactive()
    {
        return $this->state([
            'status' => 'inactive',
        ]);
    }

    /**
     * Create a fixed-price service.
     */
    public function fixedPrice()
    {
        return $this->state([
            'price_type' => 'fixed',
        ]);
    }

    /**
     * Create an hourly-rate service.
     */
    public function hourlyRate()
    {
        return $this->state([
            'price_type' => 'per_hour',
            'price' => fake()->randomFloat(2, 200, 2000), // KES 200-2000 per hour
        ]);
    }

    /**
     * Create a service for a specific provider.
     */
    public function forProvider(ProviderProfile $provider)
    {
        return $this->state([
            'provider_profile_id' => $provider->id,
        ]);
    }

    /**
     * Create a service in a specific category.
     */
    public function inCategory($categoryId)
    {
        return $this->state([
            'service_category_id' => $categoryId,
        ]);
    }
}