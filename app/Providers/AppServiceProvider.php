<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;

use App\Models\Community;
use App\Observers\CommunityObserver;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Global aliases for Paytm Checksum compatibility with official docs & SDKs
        if (!class_exists('PaytmChecksum', false)) {
            class_alias(\App\Services\PaytmChecksum::class, 'PaytmChecksum');
        }
        if (!class_exists('paytm\checksum\PaytmChecksumLibrary', false)) {
            class_alias(\App\Services\PaytmChecksum::class, 'paytm\checksum\PaytmChecksumLibrary');
        }
        if (!class_exists('paytm\paytmchecksum\PaytmChecksum', false)) {
            class_alias(\App\Services\PaytmChecksum::class, 'paytm\paytmchecksum\PaytmChecksum');
        }

        Community::observe(CommunityObserver::class);

        // Razorpay Webhook Configuration Health Validation (logged at most once per day)
        if (config('app.env') !== 'testing' && !empty(config('services.razorpay.key')) && empty(config('services.razorpay.webhook_secret'))) {
            if (\Illuminate\Support\Facades\Cache::add('warn_missing_razorpay_webhook_secret', true, 86400)) {
                \Illuminate\Support\Facades\Log::warning(
                    'RAZORPAY_WEBHOOK_SECRET is missing or empty in configuration. Razorpay webhooks will reject payloads until set.'
                );
            }
        }

        // Hardened Dual-Layer Login Rate Limiter (Prevents identifier permutation bypass)
        RateLimiter::for('login', function (Request $request) {
            $loginIdentifier = strtolower(trim((string) ($request->input('login') ?? $request->input('email') ?? '')));
            return [
                Limit::perMinute(5)->by($request->ip() . '|' . $loginIdentifier),
                Limit::perMinute(20)->by($request->ip()),
            ];
        });

        // Mobile OTP Login Rate Limiter (Prevents SMS flood & brute force)
        RateLimiter::for('login-otp', function (Request $request) {
            $phone = trim((string) ($request->input('phone') ?? $request->input('mobile') ?? ''));
            return [
                Limit::perMinute(5)->by($request->ip() . '|' . $phone),
                Limit::perMinute(15)->by($request->ip()),
            ];
        });

        RateLimiter::for('otp-send', function (Request $request) {
            $rawPhone = (string) ($request->input('phone') ?? $request->input('mobile') ?? $request->input('login') ?? '');
            $cleanPhone = preg_replace('/[^0-9]/', '', $rawPhone);
            if (strlen($cleanPhone) === 12 && str_starts_with($cleanPhone, '91')) {
                $cleanPhone = substr($cleanPhone, 2);
            }
            return [
                Limit::perMinute(3)->by('otp_send_phone|' . $cleanPhone),
                Limit::perHour(10)->by('otp_send_phone_hr|' . $cleanPhone),
                Limit::perMinute(6)->by('otp_send_ip|' . $request->ip()),
            ];
        });

        RateLimiter::for('otp-verify', function (Request $request) {
            $rawPhone = (string) ($request->input('phone') ?? $request->input('mobile') ?? $request->input('login') ?? '');
            $cleanPhone = preg_replace('/[^0-9]/', '', $rawPhone);
            if (strlen($cleanPhone) === 12 && str_starts_with($cleanPhone, '91')) {
                $cleanPhone = substr($cleanPhone, 2);
            }
            $challengeId = (string) $request->input('challenge_id', '');
            return [
                Limit::perMinute(10)->by('otp_verify_phone|' . $cleanPhone . '|' . $challengeId),
                Limit::perMinute(15)->by('otp_verify_ip|' . $request->ip()),
            ];
        });

        RateLimiter::for('register', function (Request $request) {
            return Limit::perHour(10)->by($request->ip());
        });

        RateLimiter::for('password-reset', function (Request $request) {
            $email = strtolower(trim((string) $request->input('email', '')));
            return [
                Limit::perMinutes(15, 3)->by($request->ip() . '|' . $email),
                Limit::perMinute(10)->by($request->ip()),
            ];
        });
    }
}
