<?php

namespace App\Http\Controllers\Provider;

use App\Http\Controllers\Controller;
use App\Http\Requests\Provider\SyncNeighborhoodsRequest;
use App\Http\Resources\Provider\NeighborhoodResource; // 1. Import the new resource
use Illuminate\Http\JsonResponse;

class ProviderNeighborhoodController extends Controller
{
    /**
     * Handle the incoming request to sync provider neighborhoods.
     */
    public function __invoke(SyncNeighborhoodsRequest $request): JsonResponse
    {
        // Get the currently authenticated user
        $user = $request->user();

        // Check if the user has a provider profile
        if (!$user->providerProfile) {
            return response()->json([
                'message' => 'Provider profile not found. Please complete your provider onboarding first.',
            ], 403);
        }

        // Sync the neighborhoods using the validated neighborhood IDs
        $user->providerProfile->neighborhoods()->sync($request->neighborhood_ids);

        // Load the updated neighborhoods for the response
        $user->providerProfile->load('neighborhoods');

        // 2. Use the resource to format the response
        return response()->json([
            'message' => 'Service areas updated successfully',
            'neighborhoods' => NeighborhoodResource::collection($user->providerProfile->neighborhoods),
        ], 200);
    }
}

