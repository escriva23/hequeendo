<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\ProviderProfile>
 */
class ProviderProfileFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition()
    {
        $businessTypes = [
            'Plumbing Services', 'Electrical Solutions', 'Cleaning Services', 
            'Gardening & Landscaping', 'Home Repairs', 'Carpentry Works',
            'Painting Services', 'Catering Services', 'Security Services',
            'IT Support Services', 'Beauty & Wellness', 'Tailoring Services'
        ];

        $businessSuffixes = ['Ltd', 'Co.', 'Services', 'Solutions', 'Enterprise', 'Group'];

        return [
            'user_id' => User::factory(),
            'business_name' => fake()->company() . ' ' . fake()->randomElement($businessSuffixes),
            'business_email' => fake()->unique()->companyEmail(),
            'phone_number' => $this->generateKenyanPhone(),
            'id_number' => fake()->numerify('########'), // 8-digit Kenyan ID format
            'business_description' => fake()->paragraph(3),
            'years_of_experience' => fake()->numberBetween(1, 20),
        ];
    }

    /**
     * Generate a realistic Kenyan phone number.
     *
     * @return string
     */
    private function generateKenyanPhone()
    {
        $prefixes = ['701', '702', '703', '704', '705', '706', '707', '708', '709', 
                     '710', '711', '712', '713', '714', '715', '716', '717', '718', '719',
                     '720', '721', '722', '723', '724', '725', '726', '727', '728', '729'];
        
        return '254' . fake()->randomElement($prefixes) . fake()->numerify('######');
    }

    /**
     * Create a provider profile for a specific user.
     */
    public function forUser(User $user)
    {
        return $this->state([
            'user_id' => $user->id,
        ]);
    }
}