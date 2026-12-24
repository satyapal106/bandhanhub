<?php

namespace App\Http\Middleware;

use App\Enums\AuthNextAction;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAccountActive
{
    /**
     * Handle an incoming request.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::user() ?? $request->user();

        if ($user) {
            // Admins can always access the system
            if ($user->isAdmin() || $user->hasRole('Super Admin')) {
                return $next($request);
            }

            if (!$user->isOperable()) {
                $status = strtolower((string) (is_string($user->status) ? $user->status : ($user->status?->value ?? 'inactive')));

                // Revoke current Sanctum token if authenticated via Bearer token
                if ($request->bearerToken() && method_exists($user, 'currentAccessToken')) {
                    $token = $user->currentAccessToken();
                    if ($token && method_exists($token, 'delete')) {
                        $token->delete();
                    }
                }

                // Safely log out web session if present without crashing stateless API guards
                Auth::guard('web')->logout();
                if ($request->hasSession()) {
                    $request->session()->invalidate();
                    $request->session()->regenerateToken();
                }

                $nextAction = match ($status) {
                    'suspended'        => AuthNextAction::ACCOUNT_SUSPENDED->value,
                    'blocked'          => AuthNextAction::ACCOUNT_BANNED->value,
                    'deletion_pending' => AuthNextAction::ACCOUNT_DELETION_PENDING->value,
                    'deactivated'      => AuthNextAction::REACTIVATION_REQUIRED->value,
                    default            => AuthNextAction::ACCOUNT_BANNED->value,
                };

                $message = match ($status) {
                    'suspended'        => 'Your account has been suspended by administration. Please contact support.',
                    'blocked'          => 'Your account has been blocked due to policy violations.',
                    'deleted'          => 'This account has been deleted.',
                    'deletion_pending' => 'Your account deletion request is currently being processed.',
                    'deactivated'      => 'Your account is currently deactivated. Please log in again to reactivate.',
                    'rejected'         => 'Your registration was rejected. Please contact support.',
                    default            => 'Your account is inactive. Please contact support.',
                };

                if ($request->expectsJson() || $request->is('api/*')) {
                    return response()->json([
                        'status'      => false,
                        'next_action' => $nextAction,
                        'message'     => $message,
                        'account_status' => $status,
                    ], 403);
                }

                return redirect()->route('login')->withErrors(['email' => $message]);
            }
        }

        return $next($request);
    }
}
