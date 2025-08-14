<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Services\MpesaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    /**
     * The M-Pesa service instance.
     *
     * @var \App\Services\MpesaService
     */
    private $mpesaService;

    /**
     * Create a new PaymentController instance.
     *
     * @param  \App\Services\MpesaService  $mpesaService
     */
    public function __construct(MpesaService $mpesaService)
    {
        $this->mpesaService = $mpesaService;
    }

    /**
     * Initiate M-Pesa STK Push payment for a booking.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Booking  $booking
     * @return \Illuminate\Http\JsonResponse
     */
    public function payWithMpesa(Request $request, Booking $booking): JsonResponse
    {
        // Authorize the payment action
        $this->authorize('pay', $booking);

        // Load necessary relationships for the booking
        $booking->load(['user.profile', 'service']);

        // Check if booking is in a payable state
        if ($booking->status !== 'pending') {
            return response()->json([
                'message' => 'This booking has already been paid or cancelled.',
                'booking_status' => $booking->status,
            ], 422);
        }

        // Validate that user has a phone number for M-Pesa
        $userPhone = $booking->user->profile->phone ?? null;
        if (!$userPhone) {
            return response()->json([
                'message' => 'Please update your profile with a valid phone number to proceed with M-Pesa payment.',
            ], 422);
        }

        // Validate phone number format (Kenyan format)
        if (!$this->isValidKenyanPhone($userPhone)) {
            return response()->json([
                'message' => 'Please provide a valid Kenyan phone number (format: 254XXXXXXXXX).',
            ], 422);
        }

        // Check if there's already a pending payment transaction for this booking
        $existingPendingTransaction = $booking->transactions()
            ->where('type', 'payment')
            ->where('status', 'pending')
            ->exists();

        if ($existingPendingTransaction) {
            return response()->json([
                'message' => 'A payment request is already in progress for this booking. Please check your phone or wait a few minutes before trying again.',
            ], 422);
        }

        // Initiate M-Pesa STK Push
        $result = $this->mpesaService->initiateStkPush($booking);

        if ($result['success']) {
            return response()->json([
                'message' => $result['message'],
                'transaction_id' => $result['transaction_id'] ?? null,
                'checkout_request_id' => $result['checkout_request_id'] ?? null,
                'booking' => [
                    'id' => $booking->id,
                    'amount' => $booking->price,
                    'service_name' => $booking->service->name,
                ],
            ], 200);
        } else {
            return response()->json([
                'message' => $result['message'],
            ], 422);
        }
    }

    /**
     * Validate Kenyan phone number format.
     *
     * @param  string  $phone
     * @return bool
     */
    private function isValidKenyanPhone(string $phone): bool
    {
        // Remove any spaces, dashes, or plus signs
        $cleanPhone = preg_replace('/[\s\-\+]/', '', $phone);
        
        // Check if it matches Kenyan format (254XXXXXXXXX)
        return preg_match('/^254[17][0-9]{8}$/', $cleanPhone);
    }
}




