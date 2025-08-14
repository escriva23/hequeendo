<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\RegisterRequest;
use App\Models\User;
use App\Models\Profile;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;

class RegisterController extends Controller
{
    /**
     * Handle the incoming request to register a new customer.
     */
    public function __invoke(RegisterRequest $request): JsonResponse
    {
        // Create the new user
        $user = User::create([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'role' => 'customer', // Always assign customer role for this endpoint
        ]);

        // Create associated profile record
        $profile = Profile::create([
            'user_id' => $user->id,
        ]);

        $profile->refresh(); // Add this magical line

        // Refresh profile to load all database columns including NULL values
        $profile->refresh();

        // Generate Sanctum API token
        $token = $user->createToken('auth_token')->plainTextToken;

        // Return JSON response with user and token
        return response()->json([
            'message' => 'Registration successful',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'created_at' => $user->created_at,
                'profile' => $profile,
            ],
            'token' => $token,
        ], 201);
    }
}
