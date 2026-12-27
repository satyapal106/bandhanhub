<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class SiteSetting extends Model
{
    protected $fillable = [
        'key',
        'value',
        'group',
        'description',
    ];

    /**
     * Retrieve a setting value by key with forever caching.
     */
    public static function get($key, $default = null)
    {
        return Cache::rememberForever("site_settings.get.{$key}", function () use ($key, $default) {
            $setting = self::where('key', $key)->first();
            if (!$setting) {
                return $default;
            }

            $decoded = json_decode($setting->value, true);
            return (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) ? $decoded : $setting->value;
        });
    }

    /**
     * Retrieve all key-value pairs belonging to a group with forever caching.
     */
    public static function group($group)
    {
        return Cache::rememberForever("site_settings.group.{$group}", function () use ($group) {
            $settings = self::where('group', $group)->get();
            $result = [];

            foreach ($settings as $setting) {
                $decoded = json_decode($setting->value, true);
                $result[$setting->key] = (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) ? $decoded : $setting->value;
            }

            // If hero group is requested and hero_settings is missing or incomplete, merge with defaults
            if ($group === 'hero' && empty($result['hero_settings'])) {
                $result['hero_settings'] = self::getDefaultHeroSettings();
            } elseif ($group === 'hero' && !empty($result['hero_settings']) && is_array($result['hero_settings'])) {
                $result['hero_settings'] = array_merge(self::getDefaultHeroSettings(), $result['hero_settings']);
            }

            return $result;
        });
    }

    /**
     * Set or update a setting value and invalidate caches.
     */
    public static function set($key, $value, $group = 'general', $description = null)
    {
        $encodedValue = is_array($value) || is_object($value) ? json_encode($value) : $value;

        $setting = self::updateOrCreate(
            ['key' => $key],
            [
                'value'       => $encodedValue,
                'group'       => $group,
                'description' => $description,
            ]
        );

        Cache::forget("site_settings.get.{$key}");
        Cache::forget("site_settings.group.{$group}");

        return $setting;
    }

    /**
     * Default hero structure including secondary button & trust badges.
     */
    public static function getDefaultHeroSettings()
    {
        return [
            'desktop_image'         => 'assets/images/bandhan_hero_perfect.png',
            'mobile_image'          => 'assets/images/bandhan_hero_perfect.png',
            'object_position'       => [
                'x' => 50,
                'y' => 35,
            ],
            'overlay'               => 60,
            'bottom_overlay'        => 75,
            'pattern'               => 25,
            'title'                 => '',
            'subtitle'              => '',
            'primary_button_text'   => '',
            'primary_button_url'    => '',
            'secondary_button_text' => '',
            'secondary_button_url'  => '',
            'trust_badges'          => [
                'Verified Profiles',
                'Secure Platform',
                'Privacy Protected',
            ],
        ];
    }

    /**
     * Default general settings.
     */
    public static function getDefaultGeneralSettings()
    {
        return [
            'site_name'    => 'BandhanHub',
            'site_tagline' => 'India\'s Most Trusted Matrimonial Platform',
            'site_logo'    => '',
            'site_favicon' => '',
        ];
    }

    /**
     * Default payment gateway settings.
     */
    public static function getDefaultPaymentSettings(): array
    {
        return [
            'active_gateway'          => 'razorpay',
            'razorpay_key'            => (string) config('services.razorpay.key', ''),
            'razorpay_secret'         => (string) config('services.razorpay.secret', ''),
            'razorpay_webhook_secret' => (string) config('services.razorpay.webhook_secret', ''),
            'razorpay_mode'           => 'test',
            'paytm_mid'               => (string) config('services.paytm.mid', ''),
            'paytm_merchant_key'      => (string) config('services.paytm.merchant_key', ''),
            'paytm_website'           => (string) config('services.paytm.website', 'WEBSTAGING'),
            'paytm_environment'       => (string) config('services.paytm.environment', 'staging'),
        ];
    }

    /**
     * Retrieve merged payment settings with defaults.
     */
    public static function getPaymentSettings(): array
    {
        $settings = self::get('payment_settings', []);
        if (!is_array($settings)) {
            $settings = [];
        }

        $defaults = self::getDefaultPaymentSettings();
        $merged = array_merge($defaults, array_filter($settings, fn($v) => $v !== null && $v !== ''));

        // If individual active_payment_gateway key exists, synchronize it
        $individualActive = self::get('active_payment_gateway');
        if (!empty($individualActive) && in_array($individualActive, ['razorpay', 'paytm'], true)) {
            $merged['active_gateway'] = $individualActive;
        }

        return $merged;
    }

    /**
     * Get the currently active payment gateway slug ('razorpay' or 'paytm').
     * Guaranteed that only ONE gateway is returned as active.
     */
    public static function getActivePaymentGateway(): string
    {
        $individualActive = self::get('active_payment_gateway');
        if (!empty($individualActive) && in_array($individualActive, ['razorpay', 'paytm'], true)) {
            return $individualActive;
        }

        $paymentSettings = self::get('payment_settings');
        if (is_array($paymentSettings) && !empty($paymentSettings['active_gateway']) && in_array($paymentSettings['active_gateway'], ['razorpay', 'paytm'], true)) {
            return $paymentSettings['active_gateway'];
        }

        return 'razorpay';
    }

    /**
     * Default referral program settings.
     */
    public static function getDefaultReferralSettings(): array
    {
        return [
            'is_enabled'               => true,
            'reward_mode'              => 'both', // both, referrer_only, friend_only
            'referrer_reward_days'     => 2,
            'friend_reward_days'       => 2,
            'trial_plan_id'            => null,
            'friend_trigger'           => 'signup_otp',       // signup, signup_otp, profile_complete
            'referrer_trigger'         => 'profile_complete', // signup, signup_otp, profile_complete, admin_verified
            'min_profile_completion'   => 60,
            'require_photo_for_reward' => true,
            'monthly_referrer_cap'     => 10,
            'play_store_url'           => 'https://play.google.com/store/apps/details?id=com.bandhanhub',
            'share_message_template'   => 'Join BandhanHub Matrimony using my referral code {code} and get {friend_days} Days Free Premium Trial! Download App: {link}',
        ];
    }

    /**
     * Retrieve merged referral settings with defaults.
     */
    public static function getReferralSettings(): array
    {
        $settings = self::get('referral_settings', []);
        if (!is_array($settings)) {
            $settings = [];
        }

        $merged = array_merge(self::getDefaultReferralSettings(), $settings);
        $merged['is_enabled'] = (bool) ($merged['is_enabled'] ?? true);
        $merged['referrer_reward_days'] = max(0, (int) ($merged['referrer_reward_days'] ?? 2));
        $merged['friend_reward_days'] = max(0, (int) ($merged['friend_reward_days'] ?? 2));
        $merged['min_profile_completion'] = max(0, min(100, (int) ($merged['min_profile_completion'] ?? 60)));
        $merged['require_photo_for_reward'] = (bool) ($merged['require_photo_for_reward'] ?? true);
        $merged['monthly_referrer_cap'] = max(0, (int) ($merged['monthly_referrer_cap'] ?? 10));
        $merged['trial_plan_id'] = !empty($merged['trial_plan_id']) ? (int) $merged['trial_plan_id'] : null;
        $merged['play_store_url'] = !empty($merged['play_store_url'])
            ? trim((string) $merged['play_store_url'])
            : 'https://play.google.com/store/apps/details?id=com.bandhanhub';

        return $merged;
    }

    /**
     * Initialize all default settings into database if not present.
     */
    public static function initDefaults()
    {
        if (!self::where('key', 'hero_settings')->exists()) {
            self::set('hero_settings', self::getDefaultHeroSettings(), 'hero', 'Hero Section Configuration');
        }

        if (!self::where('key', 'general_settings')->exists()) {
            self::set('general_settings', self::getDefaultGeneralSettings(), 'general', 'General Site Configuration');
        }

        if (!self::where('key', 'payment_settings')->exists()) {
            self::set('payment_settings', self::getDefaultPaymentSettings(), 'payment', 'Payment Gateway Settings');
        }

        if (!self::where('key', 'active_payment_gateway')->exists()) {
            self::set('active_payment_gateway', 'razorpay', 'payment', 'Active Payment Gateway');
        }

        if (!self::where('key', 'referral_settings')->exists()) {
            self::set('referral_settings', self::getDefaultReferralSettings(), 'referral', 'Referral Program Configuration');
        }
    }
}
