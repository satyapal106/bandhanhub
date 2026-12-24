<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ApiKeyMiddleware
{
    /**
     * Handle an incoming request.
     * Checks if request has a valid X-API-KEY header or query param matching the APP_API_KEY.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $validKey = config('app.api_key', env('APP_API_KEY', 'bandhanhub_secret_api_key_2026'));

        // Retrieve API key from Header (X-API-KEY, X-APP-KEY, or Authorization header) or Query Param
        $providedKey = $request->header('X-API-KEY')
            ?? $request->header('x-api-key')
            ?? $request->header('X-APP-KEY')
            ?? $request->header('x-app-key')
            ?? $request->query('api_key');

        if (!$providedKey || !hash_equals((string) $validKey, (string) $providedKey)) {
            return response()->json([
                'status'  => false,
                'message' => 'Unauthorized access. Invalid or missing X-API-KEY header.',
                'error'   => 'INVALID_API_KEY',
            ], 401);
        }

        return $next($request);
    }
}
