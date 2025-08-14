<?php

namespace App\Http\Controllers;

use App\Services\MpesaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class MpesaCallbackController extends Controller
{
    /**
     * The M-Pesa service instance.
     *
     * @var \App\Services\MpesaService
     */
    private $mpesaService;

    /**
     * Create a new MpesaCallbackController instance.
     *
     * @param  \App\Services\MpesaService  $mpesaService
     */
    public function __construct(MpesaService $mpesaService)
    {
        $this->mpesaService = $mpesaService;
    }

    /**
     * Handle the M-Pesa STK Push callback from Safaricom Daraja API.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function __invoke(Request $request): JsonResponse
    {
        $payload = $request->all();

        // Log the incoming callback for audit purposes
        Log::info('M-Pesa STK Push callback received', [
            'payload' => $payload,
        ]);

        try {
            // Process the callback using the MpesaService
            $this->mpesaService->processStkCallback($payload);

            // Safaricom expects a specific success response format
            return response()->json([
                'ResultCode' => 0,
                'ResultDesc' => 'Callback processed successfully'
            ], 200);

        } catch (\Exception $e) {
            // Log any unexpected errors
            Log::error('M-Pesa callback processing exception', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            // Still return success to Safaricom to prevent endless retries
            return response()->json([
                'ResultCode' => 0, // Or a non-zero code if you want Safaricom to know about the failure
                'ResultDesc' => 'Callback received but an internal error occurred.'
            ], 200);
        }
    }
}
