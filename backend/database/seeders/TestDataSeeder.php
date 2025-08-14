<?php
namespace Database\Seeders;

use App\Models\User;
use App\Models\ProviderProfile;
use App\Models\Service;
use App\Models\Booking;
use Illuminate\Database\Seeder;

class TestDataSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Create a Provider User
        $providerUser = User::factory()->create([
            'name' => 'John The Plumber',
            'email' => 'provider@hequeendo.com',
            'role' => 'customer', // Starts as customer
        ]);
        $providerProfile = ProviderProfile::factory()->create([
            'user_id' => $providerUser->id,
            'business_name' => 'Nairobi Best Plumbing',
        ]);
        $service = Service::factory()->create([
            'provider_profile_id' => $providerProfile->id,
            'service_category_id' => 1, // Plumbing
            'name' => 'Emergency Pipe Repair',
        ]);

        // 2. Create a Customer User with a phone number in their profile
        $customerUser = User::factory()->create([
            'name' => 'Jane Customer',
            'email' => 'customer@hequeendo.com',
            'role' => 'customer',
        ]);
        $customerUser->profile()->create([
            'phone' => '254712345678', // Test phone number
        ]);

        // 3. Create a Booking for the customer
        Booking::factory()->pending()->create([
            'user_id' => $customerUser->id,
            'provider_profile_id' => $providerProfile->id,
            'service_id' => $service->id,
        ]);
    }
}