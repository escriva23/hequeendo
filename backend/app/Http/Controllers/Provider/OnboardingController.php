<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Http\Requests\Provider\OnboardingRequest;
use App\Models\ProviderProfile;
use Illuminate\Http\JsonResponse;

class OnboardingController extends Controller
{
    /**
     * Handle the incoming request to onboard a user as a service provider.
     */
    public function __invoke(OnboardingRequest $request): JsonResponse
    {
        // Get the currently authenticated user
        $user = $request->user();

        // Check if the user already has a provider profile
        if ($user->providerProfile) {
            return response()->json([
                'message' => 'Provider profile already exists',
            ], 409);
        }

        // Create a new provider profile with validated data
        $providerProfile = ProviderProfile::create([
            'user_id' => $user->id,
            'business_name' => $request->business_name,
            'business_email' => $request->business_email,
            'phone_number' => $request->phone_number,
            'id_number' => $request->id_number,
            'business_description' => $request->business_description,
            'years_of_experience' => $request->years_of_experience,
        ]);

        // Refresh to ensure all attributes are loaded (including nullable ones)
        $providerProfile->refresh();

        // Return successful response with the created provider profile
        return response()->json([
            'message' => 'Provider profile created successfully',
            'providerProfile' => $providerProfile,
        ], 201);
    }
}

