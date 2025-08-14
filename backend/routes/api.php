<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\Customer\ProviderSearchController;
use App\Http\Controllers\Customer\ServiceCategoryController;
use App\Http\Controllers\MpesaCallbackController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\Provider\OnboardingController;
use App\Http\Controllers\Provider\ProviderNeighborhoodController;
use App\Http\Controllers\ReviewController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\StripePaymentController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| is assigned the "api" middleware group. Enjoy building your API!
|
*/

Route::post('/register', RegisterController::class);
Route::post('/login', LoginController::class);

// Public routes - no authentication required
Route::get('/categories', [ServiceCategoryController::class, 'index']);
Route::get('/providers/search', ProviderSearchController::class);

// Payment gateway callback routes - must be public (server-to-server)
Route::post('/mpesa/callback', MpesaCallbackController::class);
Route::post('/stripe/webhook', [StripePaymentController::class, 'handleWebhook']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/user', function (Request $request) {
        return $request->user();
    });
    
    // Customer routes
    Route::post('/bookings', [BookingController::class, 'store']);
    Route::post('/bookings/{booking}/pay', [PaymentController::class, 'payWithMpesa']);
    Route::post('/bookings/{booking}/pay-with-card', [StripePaymentController::class, 'createPaymentIntent']);
    Route::post('/bookings/{booking}/reviews', [ReviewController::class, 'store']);
    
    // Provider routes
    Route::post('/provider/onboard', OnboardingController::class);
    Route::put('/provider/neighborhoods', ProviderNeighborhoodController::class);
    Route::apiResource('/provider/services', ServiceController::class);
});
