<?php

namespace App\Http\Middleware;

use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken as Middleware;

class VerifyCsrfToken extends Middleware
{
    /**
     * The URIs that should be excluded from CSRF verification.
     *
     * @var array<int, string>
     */
    protected $except = [
        'api/mpesa/callback', // M-Pesa STK Push callback from Safaricom
        'api/stripe/webhook', // Stripe webhook for payment events
    ];
}
