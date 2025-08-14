<?php

namespace App\Policies;

use App\Models\Service;
use App\Models\User;
use Illuminate\Auth\Access\HandlesAuthorization;

class ServicePolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any services.
     */
    public function viewAny(User $user): bool
    {
        // User must have a provider profile to view services
        return $user->providerProfile !== null;
    }

    /**
     * Determine whether the user can view the service.
     */
    public function view(User $user, Service $service): bool
    {
        // User can only view their own services
        return $user->providerProfile 
            && $user->providerProfile->id === $service->provider_profile_id;
    }

    /**
     * Determine whether the user can create services.
     */
    public function create(User $user): bool
    {
        // User must have a provider profile to create services
        return $user->providerProfile !== null;
    }

    /**
     * Determine whether the user can update the service.
     */
    public function update(User $user, Service $service): bool
    {
        // User can only update their own services
        return $user->providerProfile 
            && $user->providerProfile->id === $service->provider_profile_id;
    }

    /**
     * Determine whether the user can delete the service.
     */
    public function delete(User $user, Service $service): bool
    {
        // User can only delete their own services
        return $user->providerProfile 
            && $user->providerProfile->id === $service->provider_profile_id;
    }
}


