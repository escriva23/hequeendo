<?php

namespace Database\Factories;

use App\Models\User;
use App\Models\ProviderProfile;
use App\Models\Service;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Booking>
 */
class BookingFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition()
    {
        $bookingNotes = [
            'Please call when you arrive at the gate.',
            'Service needed urgently, flexible with timing.',
            'First floor apartment, blue door.',
            'Please bring all necessary tools and materials.',
            'Available weekdays after 2 PM.',
            'Pet-friendly service provider preferred.',
            'Please provide cost estimate before starting work.',
            'Emergency repair needed as soon as possible.',
            'Regular maintenance service, no rush.',
            'Please clean up after completing the work.'
        ];

        return [
            'user_id' => User::factory(),
            'provider_profile_id' => ProviderProfile::factory(),
            'service_id' => Service::factory(),
            'booking_time' => fake()->dateTimeBetween('now', '+30 days'),
            'status' => fake()->randomElement(['pending', 'confirmed', 'in_progress', 'completed', 'cancelled']),
            'price' => fake()->randomFloat(2, 500, 15000), // KES 500 to 15,000
            'notes' => fake()->optional(0.7)->randomElement($bookingNotes), // 70% chance of having notes
        ];
    }

    /**
     * Create a pending booking.
     */
    public function pending()
    {
        return $this->state([
            'status' => 'pending',
        ]);
    }

    /**
     * Create a confirmed booking.
     */
    public function confirmed()
    {
        return $this->state([
            'status' => 'confirmed',
            'booking_time' => fake()->dateTimeBetween('+1 day', '+14 days'),
        ]);
    }

    /**
     * Create a completed booking.
     */
    public function completed()
    {
        return $this->state([
            'status' => 'completed',
            'booking_time' => fake()->dateTimeBetween('-30 days', '-1 day'),
        ]);
    }

    /**
     * Create an in-progress booking.
     */
    public function inProgress()
    {
        return $this->state([
            'status' => 'in_progress',
            'booking_time' => fake()->dateTimeBetween('-1 day', 'now'),
        ]);
    }

    /**
     * Create a cancelled booking.
     */
    public function cancelled()
    {
        return $this->state([
            'status' => 'cancelled',
        ]);
    }

    /**
     * Create a booking for a specific customer.
     */
    public function forCustomer(User $customer)
    {
        return $this->state([
            'user_id' => $customer->id,
        ]);
    }

    /**
     * Create a booking with a specific provider.
     */
    public function withProvider(ProviderProfile $provider)
    {
        return $this->state([
            'provider_profile_id' => $provider->id,
        ]);
    }

    /**
     * Create a booking for a specific service.
     */
    public function forService(Service $service)
    {
        return $this->state([
            'service_id' => $service->id,
            'provider_profile_id' => $service->provider_profile_id,
            'price' => $service->price, // Use the service's actual price
        ]);
    }

    /**
     * Create a booking scheduled for the future.
     */
    public function future()
    {
        return $this->state([
            'booking_time' => fake()->dateTimeBetween('+1 hour', '+30 days'),
            'status' => fake()->randomElement(['pending', 'confirmed']),
        ]);
    }

    /**
     * Create a booking scheduled for the past.
     */
    public function past()
    {
        return $this->state([
            'booking_time' => fake()->dateTimeBetween('-30 days', '-1 hour'),
            'status' => fake()->randomElement(['completed', 'cancelled']),
        ]);
    }
}