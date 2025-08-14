<?php

namespace App\Services;

use App\Models\Booking;
use App\Models\Transaction;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class MpesaService
{
    /**
     * M-Pesa configuration from services config.
     *
     * @var array
     */
    private $config;

    /**
     * Create a new MpesaService instance.
     */
    public function __construct()
    {
        $this->config = config('services.mpesa');
    }

    /**
     * Initiate M-Pesa STK Push for a booking.
     * THIS METHOD IS MODIFIED FOR TESTING.
     *
     * @param  \App\Models\Booking  $booking
     * @return array
     */
    public function initiateStkPush(Booking $booking)
    {
        // For testing, we will not contact the real M-Pesa API.
        // We will just create the pending transaction and return its reference ID.

        $transaction = $this->createPendingTransaction($booking);

        Log::info('M-Pesa STK Push SIMULATED for testing.', [
            'booking_id' => $booking->id,
            'transaction_id' => $transaction->id,
            'checkout_request_id' => $transaction->reference,
        ]);

        return [
            'success' => true,
            'message' => 'STK Push SIMULATED successfully.',
            'transaction_id' => $transaction->id,
            'checkout_request_id' => $transaction->reference, // This is the ID we need
        ];
    }

    /**
     * Process M-Pesa STK Push callback from Safaricom Daraja API.
     *
     * @param  array  $payload
     * @return array
     */
    public function processStkCallback(array $payload)
    {
        try {
            Log::info('Processing M-Pesa STK Push callback', [
                'payload' => $payload,
                'timestamp' => now()->toISOString(),
            ]);

            $stkCallback = $payload['Body']['stkCallback'] ?? null;
            
            if (!$stkCallback) {
                Log::error('Invalid M-Pesa callback payload structure', ['payload' => $payload]);
                return ['success' => false, 'message' => 'Invalid callback payload structure'];
            }

            $checkoutRequestId = $stkCallback['CheckoutRequestID'] ?? null;
            $resultCode = $stkCallback['ResultCode'] ?? null;
            $resultDesc = $stkCallback['ResultDesc'] ?? 'No description provided';

            if (!$checkoutRequestId) {
                Log::error('Missing CheckoutRequestID in M-Pesa callback', ['payload' => $payload]);
                return ['success' => false, 'message' => 'Missing CheckoutRequestID in callback'];
            }

            $transaction = Transaction::where('reference', $checkoutRequestId)
                ->where('type', 'payment')
                ->first();

            if (!$transaction) {
                Log::error('Transaction not found for CheckoutRequestID', [
                    'checkout_request_id' => $checkoutRequestId,
                    'payload' => $payload,
                ]);
                return ['success' => false, 'message' => 'Transaction not found', 'checkout_request_id' => $checkoutRequestId];
            }

            if ($transaction->status !== 'pending') {
                Log::info('Transaction already processed - skipping duplicate callback', [
                    'transaction_id' => $transaction->id,
                    'current_status' => $transaction->status,
                ]);
                return ['success' => true, 'message' => 'Transaction already processed'];
            }

            $booking = $transaction->transactable;
            
            if (!$booking || !($booking instanceof Booking)) {
                Log::error('Associated booking not found or invalid for transaction', [
                    'transaction_id' => $transaction->id,
                ]);
                return ['success' => false, 'message' => 'Associated booking not found'];
            }

            return DB::transaction(function () use ($transaction, $booking, $resultCode, $resultDesc, $stkCallback) {
                if ($resultCode === 0 || $resultCode === '0') {
                    $this->processSuccessfulPayment($transaction, $booking, $stkCallback);
                    return ['success' => true, 'message' => 'Payment processed successfully'];
                } else {
                    $this->processFailedPayment($transaction, $resultDesc);
                    return ['success' => true, 'message' => 'Payment failure processed'];
                }
            });

        } catch (\Exception $e) {
            Log::error('Exception while processing M-Pesa callback', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
                'payload' => $payload,
            ]);
            return ['success' => false, 'message' => 'Exception occurred during callback processing'];
        }
    }

    /**
     * Create a pending transaction record for audit trail.
     *
     * @param  \App\Models\Booking  $booking
     * @return \App\Models\Transaction
     */
    private function createPendingTransaction(Booking $booking)
    {
        return $booking->transactions()->create([
            'user_id' => $booking->user_id,
            'amount' => $booking->price,
            'type' => 'payment',
            'status' => 'pending',
            'reference' => 'ws_CO_' . uniqid(), // Simulate a real CheckoutRequestID
            'description' => 'M-Pesa payment for booking #' . $booking->id . ' - ' . $booking->service->name,
        ]);
    }

    /**
     * Process a successful M-Pesa payment.
     */
    private function processSuccessfulPayment(Transaction $transaction, Booking $booking, array $stkCallback)
    {
        $callbackMetadata = $stkCallback['CallbackMetadata']['Item'] ?? [];
        $receiptNumber = null;

        foreach ($callbackMetadata as $item) {
            if (($item['Name'] ?? '') === 'MpesaReceiptNumber') {
                $receiptNumber = $item['Value'] ?? null;
                break;
            }
        }

        $transaction->update([
            'status' => 'completed',
            'description' => $transaction->description . ' - COMPLETED' . ($receiptNumber ? ' | Receipt: ' . $receiptNumber : ''),
        ]);

        $booking->update(['status' => 'confirmed']);
    }

    /**
     * Process a failed M-Pesa payment.
     */
    private function processFailedPayment(Transaction $transaction, string $resultDesc)
    {
        $transaction->update([
            'status' => 'failed',
            'description' => $transaction->description . ' - FAILED: ' . $resultDesc,
        ]);
    }
}