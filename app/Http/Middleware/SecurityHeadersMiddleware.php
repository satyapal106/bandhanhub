<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeadersMiddleware
{
    /**
     * Handle an incoming request and apply production-grade security headers.
     */
    public function handle(Request $request, Closure $next): Response
    {
        // 1. Generate per-request cryptographically secure base64 Nonce
        $nonce = base64_encode(random_bytes(16));
        $request->attributes->set('csp_nonce', $nonce);

        if (function_exists('view')) {
            view()->share('cspNonce', $nonce);
        }

        if (class_exists(\Illuminate\Support\Facades\Vite::class)) {
            \Illuminate\Support\Facades\Vite::useCspNonce($nonce);
        }

        $response = $next($request);

        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'DENY');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        $response->headers->set('Permissions-Policy', 'camera=(), microphone=(), geolocation=()');

        // Content Security Policy (whitelisting self, Razorpay, Paytm, CDNs and fonts)
        $csp = "default-src 'self'; " .
               "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://checkout.razorpay.com https://cdn.tailwindcss.com https://cdn.jsdelivr.net https://code.jquery.com https://*.paytmpayments.com https://securestage.paytmpayments.com https://secure.paytmpayments.com https://paytmpayments.com https://*.paytm.com https://*.paytm.in; " .
               "frame-src 'self' https://api.razorpay.com https://checkout.razorpay.com https://*.paytmpayments.com https://securestage.paytmpayments.com https://secure.paytmpayments.com https://paytmpayments.com https://*.paytm.com https://*.paytm.in; " .
               "connect-src 'self' https://*.paytmpayments.com https://securestage.paytmpayments.com https://secure.paytmpayments.com https://paytmpayments.com https://*.paytm.com https://*.paytm.in https://api.razorpay.com wss://*.paytmpayments.com wss://*.paytm.com; " .
               "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdn.fontsource.com https://cdn.tailwindcss.com https://cdn.jsdelivr.net https://*.paytmpayments.com https://securestage.paytmpayments.com https://secure.paytmpayments.com https://paytmpayments.com https://*.paytm.com https://*.paytm.in; " .
               "font-src 'self' data: https://fonts.gstatic.com https://cdn.fontsource.com https://cdn.jsdelivr.net https://*.paytmpayments.com https://securestage.paytmpayments.com; " .
               "img-src 'self' data: https: blob:; " .
               "object-src 'none'; " .
               "base-uri 'self'; " .
               "form-action 'self' https://*.paytmpayments.com https://securestage.paytmpayments.com https://secure.paytmpayments.com https://paytmpayments.com https://*.paytm.com https://*.paytm.in https://api.razorpay.com;";

        $response->headers->set('Content-Security-Policy', $csp);

        // Strict-Transport-Security (HSTS) only on secure HTTPS requests
        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000; includeSubDomains');
        }

        return $response;
    }
}
