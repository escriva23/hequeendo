<?php

namespace App\Http\Controllers;

use App\Models\Booking;
use App\Services\StripeService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class StripePaymentController extends Controller
{
    /**
     * The Stripe service instance.
     *
     * @var \App\Services\StripeService
     */
    private $stripeService;

    /**
     * Create a new StripePaymentController instance.
     *
     * @param  \App\Services\StripeService  $stripeService
     */
    public function __construct(StripeService $stripeService)
    {
        $this->stripeService = $stripeService;
    }

    /**
     * Create a Stripe Payment Intent for a booking.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \App\Models\Booking  $booking
     * @return \Illuminate\Http\JsonResponse
     */
    public function createPaymentIntent(Request $request, Booking $booking): JsonResponse
    {
        // Authorize that the user owns the booking
        $this->authorize('pay', $booking);

        // Load necessary relationships for the booking
        $booking->load(['user.profile', 'service', 'providerProfile']);

        // Check if booking is in a payable state
        if ($booking->status !== 'pending') {
            return response()->json([
                'message' => 'This booking has already been paid or cancelled.',
                'booking_status' => $booking->status,
            ], 422);
        }

        // Validate that user has an email for receipts
        $userEmail = $booking->user->email ?? null;
        if (!$userEmail) {
            return response()->json([
                'message' => 'A valid email address is required to process card payments.',
            ], 422);
        }

        // Check if there's already a pending payment transaction for this booking
        $existingPendingTransaction = $booking->transactions()
            ->where('type', 'payment')
            ->where('status', 'pending')
            ->exists();

        if ($existingPendingTransaction) {
            return response()->json([
                'message' => 'A payment is already in progress for this booking. Please complete or cancel the existing payment before creating a new one.',
            ], 422);
        }

        // Create the Stripe Payment Intent
        $result = $this->stripeService->createPaymentIntent($booking);

        if ($result['success']) {
            return response()->json([
                'message' => 'Payment Intent created successfully',
                'client_secret' => $result['client_secret'],
                'payment_intent_id' => $result['payment_intent_id'],
                'transaction_id' => $result['transaction_id'],
                'booking' => [
                    'id' => $booking->id,
                    'amount' => $result['amount'],
                    'currency' => strtoupper($result['currency']),
                    'service_name' => $booking->service->name,
                    'provider_name' => $booking->providerProfile->business_name,
                ],
                'payment_details' => [
                    'amount_display' => $result['currency'] === 'kes' 
                        ? 'KES ' . number_format($result['amount'], 2)
                        : strtoupper($result['currency']) . ' ' . number_format($result['amount'], 2),
                    'description' => 'Payment for ' . $booking->service->name,
                    'receipt_email' => $userEmail,
                ],
            ], 200);
        } else {
            return response()->json([
                'message' => $result['message'],
                'error_code' => $result['error_code'] ?? null,
            ], 422);
        }
    }

    /**
     * Handle Stripe webhook events.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function handleWebhook(Request $request): JsonResponse
    {
        // Get the raw payload and create a dummy signature for local testing
        $payload = $request->all();
        $signatureHeader = 'dummy-signature-for-local-testing';

        // --- TEMPORARY CHANGE FOR LOCAL TESTING ---
        // We are bypassing the check for a real signature header.
        /*
        if (!$signatureHeader) {
            Log::error('Stripe webhook missing signature header', [
                'ip_address' => $request->ip(),
                'payload' => $payload,
            ]);

            return response()->json([
                'error' => 'Missing signature header'
            ], 400);
        }
        */
        // --- END OF TEMPORARY CHANGE ---

        // Log the incoming webhook for audit purposes
        Log::info('Stripe webhook received', [
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'signature_header' => $signatureHeader ? 'present (dummy)' : 'missing',
            'payload_size' => strlen(json_encode($payload)),
            'timestamp' => now()->toISOString(),
        ]);

        try {
            // Process the webhook using the StripeService
            $result = $this->stripeService->handleWebhook($payload, $signatureHeader);

            if ($result['success']) {
                Log::info('Stripe webhook processed successfully', [
                    'event_type' => $result['event_type'] ?? 'unknown',
                    'transaction_id' => $result['transaction_id'] ?? null,
                    'status' => $result['status'] ?? null,
                ]);

                return response()->json([
                    'message' => 'Webhook processed successfully'
                ], 200);
            } else {
                Log::warning('Stripe webhook processing failed', [
                    'error' => $result['message'] ?? 'Unknown error',
                    'error_details' => $result['error'] ?? null,
                ]);

                // Return 200 to prevent Stripe from retrying invalid webhooks
                return response()->json([
                    'message' => 'Webhook acknowledged but processing failed'
                ], 200);
            }

        } catch (\Exception $e) {
            // Log any unexpected errors
            Log::error('Stripe webhook processing exception', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'payload' => $payload,
            ]);

            // Always return 200 to Stripe to prevent endless retries
            return response()->json([
                'message' => 'Webhook received and logged'
            ], 200);
        }
    }
}



