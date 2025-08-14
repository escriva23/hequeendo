<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Http\Resources\Customer\ProviderSearchResultResource;
use App\Models\ProviderProfile;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProviderSearchController extends Controller
{
    /**
     * Handle the incoming request to search for providers.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function __invoke(Request $request)
    {
        // Validate the incoming query parameters
        $validated = $request->validate([
            'service_category_id' => [
                'nullable',
                'integer',
                'exists:service_categories,id'
            ],
            'neighborhood_id' => [
                'nullable',
                'integer',
                'exists:neighborhoods,id'
            ],
        ]);

        // Start building the query
        $query = ProviderProfile::query();

        // Filter by service category if provided
        if (!empty($validated['service_category_id'])) {
            $query->whereHas('services', function ($q) use ($validated) {
                $q->where('service_category_id', $validated['service_category_id'])
                  ->where('status', 'active'); // Only include active services
            });
        }

        // Filter by neighborhood if provided
        if (!empty($validated['neighborhood_id'])) {
            $query->whereHas('neighborhoods', function ($q) use ($validated) {
                $q->where('neighborhood_id', $validated['neighborhood_id']);
            });
        }

        // Eager load all necessary relationships to prevent N+1 queries
        $query->with([
            'user:id,name', // Only load id and name from user
            'neighborhoods:id,name', // Only load id and name from neighborhoods
            'services' => function ($q) {
                $q->where('status', 'active') // Only load active services
                  ->select('id', 'provider_profile_id', 'service_category_id', 'name', 'description', 'price', 'price_type', 'status');
            },
            'services.serviceCategory:id,name,slug', // Load service category for each service
        ]);

        // Execute the query with pagination
        $providers = $query->paginate(20);

        // Return the results using the dedicated resource
        return ProviderSearchResultResource::collection($providers);
    }
}




