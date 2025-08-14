<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Stripe\Exception\SignatureVerificationException;
use Stripe\PaymentIntent;
use Stripe\Stripe;
use Stripe\Webhook;

class StripeService
{
    /**
     * Stripe configuration from services config.
     *
     * @var array
     */
    private $config;

    /**
     * Create a new StripeService instance.
     */
    public function __construct()
    {
        $this->config = config('services.stripe');
        
        // Set the Stripe API key and version
        Stripe::setApiKey($this->config['secret']);
        Stripe::setApiVersion($this->config['api_version']);
    }

    /**
     * Create a Stripe Payment Intent for a booking.
     *
     * @param  \App\Models\Booking  $booking
     * @return array
     */
    public function createPaymentIntent(Booking $booking)
    {
        try {
            // First, create a pending transaction record for audit trail
            $transaction = $this->createPendingTransaction($booking);

            // Convert amount to cents (Stripe requires amounts in smallest currency unit)
            $amountInCents = (int) ($booking->price * 100);

            // Create the Stripe Payment Intent
            $paymentIntent = PaymentIntent::create([
                'amount' => $amountInCents,
                'currency' => $this->config['currency'],
                'payment_method_types' => ['card'],
                'metadata' => [
                    'booking_id' => $booking->id,
                    'transaction_id' => $transaction->id,
                    'customer_email' => $booking->user->email ?? 'unknown',
                    'service_name' => $booking->service->name ?? 'Unknown Service',
                    'provider_name' => $booking->providerProfile->business_name ?? 'Unknown Provider',
                ],
                'description' => 'Payment for ' . ($booking->service->name ?? 'service') . ' - Booking #' . $booking->id,
                'receipt_email' => $booking->user->email,
            ]);

            // Update our transaction with the Stripe Payment Intent ID
            $transaction->update([
                'reference' => $paymentIntent->id,
                'description' => $transaction->description . ' (Stripe Payment Intent: ' . $paymentIntent->id . ')',
            ]);

            Log::info('Stripe Payment Intent created successfully', [
                'booking_id' => $booking->id,
                'transaction_id' => $transaction->id,
                'payment_intent_id' => $paymentIntent->id,
            ]);

            return [
                'success' => true,
                'client_secret' => $paymentIntent->client_secret,
                'payment_intent_id' => $paymentIntent->id,
                'transaction_id' => $transaction->id,
                'amount' => $booking->price,
                'currency' => $this->config['currency'],
            ];

        } catch (\Stripe\Exception\ApiErrorException $e) {
            if (isset($transaction)) {
                $this->markTransactionAsFailed($transaction, 'Stripe API Error: ' . $e->getMessage());
            }
            Log::error('Stripe Payment Intent creation failed', ['booking_id' => $booking->id, 'error' => $e->getMessage()]);
            return ['success' => false, 'message' => 'Payment service temporarily unavailable. Please try again later.'];
        } catch (\Exception $e) {
            if (isset($transaction)) {
                $this->markTransactionAsFailed($transaction, 'Unexpected error: ' . $e->getMessage());
            }
            Log::error('Stripe Payment Intent unexpected error', ['booking_id' => $booking->id, 'error' => $e->getMessage()]);
            return ['success' => false, 'message' => 'An unexpected error occurred. Please try again later.'];
        }
    }

    /**
     * Handle Stripe webhook events.
     *
     * @param  array  $payload
     * @param  string  $signatureHeader
     * @return array
     */
    public function handleWebhook(array $payload, string $signatureHeader)
    {
        try {
            // --- TEMPORARY CHANGE FOR LOCAL TESTING ---
            // In production, we MUST verify the signature. For our local simulation, we will bypass it.
            Log::warning('STRIPE WEBHOOK SIGNATURE VERIFICATION IS DISABLED FOR LOCAL TESTING.');
            $event = $payload;
            // --- END OF TEMPORARY CHANGE ---

            /*
            // THIS IS THE REAL PRODUCTION CODE TO RESTORE LATER
            // Verify the webhook signature to ensure it's from Stripe
            $event = Webhook::constructEvent(
                json_encode($payload),
                $signatureHeader,
                $this->config['webhook_secret']
            );
            */

            Log::info('Stripe webhook event received', ['event_type' => $event['type']]);

            switch ($event['type']) {
                case 'payment_intent.succeeded':
                    return $this->handlePaymentIntentSucceeded($event);
                case 'payment_intent.payment_failed':
                    return $this->handlePaymentIntentFailed($event);
                case 'payment_intent.canceled':
                    return $this->handlePaymentIntentCanceled($event);
                default:
                    return ['success' => true, 'message' => 'Event type not handled, but acknowledged'];
            }

        } catch (SignatureVerificationException $e) {
            Log::error('Stripe webhook signature verification failed', ['error' => $e->getMessage()]);
            return ['success' => false, 'message' => 'Webhook signature verification failed'];
        } catch (\Exception $e) {
            Log::error('Stripe webhook processing exception', ['error' => $e->getMessage(), 'payload' => $payload]);
            return ['success' => false, 'message' => 'Webhook processing failed'];
        }
    }

    /**
     * Handle successful payment intent.
     *
     * @param  array  $event
     * @return array
     */
    private function handlePaymentIntentSucceeded(array $event)
    {
        $paymentIntent = $event['data']['object'];
        $transactionId = $paymentIntent['metadata']['transaction_id'] ?? null;

        if (!$transactionId) {
            Log::error('Transaction ID missing from Stripe payment intent metadata', ['payment_intent_id' => $paymentIntent['id']]);
            return ['success' => false, 'message' => 'Transaction ID not found in metadata'];
        }

        $transaction = Transaction::find($transactionId);

        if (!$transaction) {
            Log::error('Transaction not found for Stripe payment intent', ['transaction_id' => $transactionId]);
            return ['success' => false, 'message' => 'Transaction not found'];
        }

        // --- TEMPORARY CHANGE FOR LOCAL TESTING ---
        // Allow processing of 'failed' transactions for testing purposes
        if ($transaction->status === 'completed') {
            Log::info('Transaction already completed - skipping duplicate webhook', ['transaction_id' => $transaction->id]);
            return ['success' => true, 'message' => 'Transaction already processed'];
        }
        
        Log::info('Processing transaction', ['transaction_id' => $transaction->id, 'current_status' => $transaction->status]);
        // --- END OF TEMPORARY CHANGE ---

        /*
        // THIS IS THE PRODUCTION CODE TO RESTORE LATER
        if ($transaction->status !== 'pending') {
            Log::info('Transaction already processed - skipping duplicate webhook', ['transaction_id' => $transaction->id]);
            return ['success' => true, 'message' => 'Transaction already processed'];
        }
        */

        $booking = $transaction->transactable;

        if (!$booking || !($booking instanceof Booking)) {
            Log::error('Associated booking not found for transaction', ['transaction_id' => $transaction->id]);
            return ['success' => false, 'message' => 'Associated booking not found'];
        }

        return DB::transaction(function () use ($transaction, $booking, $paymentIntent) {
            $transaction->update([
                'status' => 'completed',
                'reference' => $paymentIntent['id'],
                'description' => 'Stripe card payment for booking #' . $booking->id . ' - COMPLETED via webhook simulation',
            ]);
            $booking->update(['status' => 'confirmed']);
            
            Log::info('Stripe payment processed successfully', [
                'transaction_id' => $transaction->id,
                'booking_id' => $booking->id,
                'new_transaction_status' => 'completed',
                'new_booking_status' => 'confirmed'
            ]);
            
            return [
                'success' => true, 
                'message' => 'Payment processed successfully',
                'transaction_id' => $transaction->id,
                'event_type' => 'payment_intent.succeeded',
                'status' => 'completed'
            ];
        });
    }

    private function handlePaymentIntentFailed(array $event)
    {
        $paymentIntent = $event['data']['object'];
        $transactionId = $paymentIntent['metadata']['transaction_id'] ?? null;
        if (!$transactionId) { return ['success' => false, 'message' => 'Transaction ID not found']; }
        $transaction = Transaction::find($transactionId);
        if ($transaction && $transaction->status === 'pending') {
            $lastPaymentError = $paymentIntent['last_payment_error']['message'] ?? 'Payment failed';
            $this->markTransactionAsFailed($transaction, 'Stripe: ' . $lastPaymentError);
        }
        return ['success' => true, 'message' => 'Payment failure processed'];
    }

    private function handlePaymentIntentCanceled(array $event)
    {
        $paymentIntent = $event['data']['object'];
        $transactionId = $paymentIntent['metadata']['transaction_id'] ?? null;
        if (!$transactionId) { return ['success' => false, 'message' => 'Transaction ID not found']; }
        $transaction = Transaction::find($transactionId);
        if ($transaction && $transaction->status === 'pending') {
            $this->markTransactionAsFailed($transaction, 'Stripe: Payment was canceled.');
        }
        return ['success' => true, 'message' => 'Payment cancellation processed'];
    }

    private function createPendingTransaction(Booking $booking)
    {
        return $booking->transactions()->create([
            'user_id' => $booking->user_id,
            'amount' => $booking->price,
            'type' => 'payment',
            'status' => 'pending',
            'reference' => 'STRIPE_' . uniqid(),
            'description' => 'Stripe card payment for booking #' . $booking->id,
        ]);
    }

    private function markTransactionAsFailed(Transaction $transaction, string $errorMessage)
    {
        $transaction->update([
            'status' => 'failed',
            'description' => $transaction->description . ' - Failed: ' . $errorMessage,
        ]);
    }
}



