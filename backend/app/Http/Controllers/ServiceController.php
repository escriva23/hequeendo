<?php

namespace App\Http\Controllers;

use App\Http\Requests\Service\StoreRequest;
use App\Http\Requests\Service\UpdateRequest;
use App\Models\Service;
use Illuminate\Http\JsonResponse;

class ServiceController extends Controller
{
    /**
     * Apply authentication middleware to all methods.
     */
    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }

    /**
     * Display a listing of the authenticated provider's services.
     */
    public function index(): JsonResponse
    {
        $this->authorize('viewAny', Service::class);

        $services = Service::where('provider_profile_id', auth()->user()->providerProfile->id)
            ->with('serviceCategory')
            ->paginate(15);

        return response()->json($services);
    }

    /**
     * Store a newly created service in storage.
     */
    public function store(StoreRequest $request): JsonResponse
    {
        $this->authorize('create', Service::class);

        $service = Service::create([
            'provider_profile_id' => auth()->user()->providerProfile->id,
            'service_category_id' => $request->service_category_id,
            'name' => $request->name,
            'description' => $request->description,
            'price' => $request->price,
            'price_type' => $request->price_type,
            'status' => $request->status ?? 'active',
        ]);

        // Refresh to ensure all attributes are loaded
        $service->refresh();
        $service->load(['serviceCategory', 'providerProfile']);

        return response()->json([
            'message' => 'Service created successfully',
            'service' => $service,
        ], 201);
    }

    /**
     * Display the specified service.
     */
    public function show(Service $service): JsonResponse
    {
        $this->authorize('view', $service);

        $service->load(['serviceCategory', 'providerProfile']);

        return response()->json($service);
    }

    /**
     * Update the specified service in storage.
     */
    public function update(UpdateRequest $request, Service $service): JsonResponse
    {
        $this->authorize('update', $service);

        $service->update($request->validated());

        // Refresh and load relationships
        $service->refresh();
        $service->load(['serviceCategory', 'providerProfile']);

        return response()->json([
            'message' => 'Service updated successfully',
            'service' => $service,
        ]);
    }

    /**
     * Remove the specified service from storage.
     */
    public function destroy(Service $service): JsonResponse
    {
        $this->authorize('delete', $service);

        $service->delete();

        return response()->json(null, 204);
    }
}


