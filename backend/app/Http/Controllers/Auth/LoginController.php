<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class LoginController extends Controller
{
    /**
     * Handle the incoming request to authenticate a customer.
     */
    public function __invoke(LoginRequest $request): JsonResponse
    {
        // Attempt to find the user by email
        $user = User::where('email', $request->email)->first();

        // Check if user exists and password is correct
        if (!$user || !Hash::check($request->password, $user->password)) {
            return response()->json([
                'message' => 'Invalid credentials',
            ], 401);
        }

        // Delete all existing tokens for this user
        $user->tokens()->delete();

        // Generate new Sanctum API token
        $token = $user->createToken('auth_token')->plainTextToken;

        // Load the user's profile relationship
        $user->load('profile');

        // Return successful JSON response with user and token
        return response()->json([
            'message' => 'Login successful',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->role,
                'email_verified_at' => $user->email_verified_at,
                'created_at' => $user->created_at,
                'profile' => $user->profile,
            ],
            'token' => $token,
        ], 200);
    }
}

