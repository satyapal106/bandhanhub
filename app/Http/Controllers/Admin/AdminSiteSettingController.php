<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Services\PaytmService;
use App\Services\RazorpayService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;

class AdminSiteSettingController extends Controller
{
    public function __construct(
        protected RazorpayService $razorpayService,
        protected PaytmService $paytmService
    ) {}

    /**
     * Display the Enterprise CMS tabbed interface.
     */
    public function index(Request $request)
    {
        if (!auth()->user()->can('manage_settings') && !auth()->user()->hasRole('Super Admin')) {
            abort(403, 'Unauthorized to manage site settings.');
        }

        SiteSetting::initDefaults();

        $activeTab = $request->get('tab', 'hero');

        $presetBanners = [
            'assets/images/bandhan_hero_perfect.png',
            'assets/images/bandhan_hero_grand.png',
            'assets/images/bandhan_hero_royal.png',
            'assets/images/bandhan_hero_headroom.png',
            'assets/images/bandhan_hero_premium.png',
        ];

        // Retrieve current settings for active tab or all tabs
        $heroSettings = SiteSetting::group('hero')['hero_settings'] ?? SiteSetting::getDefaultHeroSettings();
        $generalSettings = SiteSetting::group('general')['general_settings'] ?? SiteSetting::getDefaultGeneralSettings();
        $seoSettings = SiteSetting::get('seo_settings', [
            'meta_title'       => 'BandhanHub | India\'s Most Trusted Matrimonial Platform',
            'meta_description' => 'Find your ideal life partner with verified profiles, secure matchmaking, and privacy-protected communication.',
            'meta_keywords'    => 'matrimony, indian wedding, marriage bureau, shaadi, jeevansathi, bandhanhub',
        ]);
        $contactSettings = SiteSetting::get('contact_settings', [
            'support_email' => 'info@bandhanhub.in',
            'phone'         => '+91 9118045094',
            'address'       => '',
            'working_hours' => 'Mon - Sat: 9:00 AM - 7:00 PM',
        ]);
        $socialSettings = SiteSetting::get('social_settings', [
            'facebook'  => 'https://facebook.com',
            'instagram' => 'https://instagram.com',
            'twitter'   => 'https://twitter.com',
            'youtube'   => 'https://youtube.com',
        ]);
        $footerSettings = SiteSetting::get('footer_settings', [
            'copyright_text' => '© ' . date('Y') . ' BandhanHub. All rights reserved.',
            'about_snippet'  => 'Connecting hearts across traditions with privacy, dignity, and advanced AI-powered compatibility verification.',
        ]);

        // Payment Gateway Settings (Strictly 1 Active Gateway at any time)
        $paymentSettings = SiteSetting::getPaymentSettings();
        $isRazorpayConfigured = $this->razorpayService->isConfigured();
        $isPaytmConfigured    = $this->paytmService->isConfigured();
        $activePaymentGateway = SiteSetting::getActivePaymentGateway();

        return view('admin.settings.index', compact(
            'activeTab',
            'presetBanners',
            'heroSettings',
            'generalSettings',
            'seoSettings',
            'contactSettings',
            'socialSettings',
            'footerSettings',
            'paymentSettings',
            'isRazorpayConfigured',
            'isPaytmConfigured',
            'activePaymentGateway'
        ));
    }

    /**
     * Update settings based on submitted tab.
     */
    public function update(Request $request)
    {
        if (!auth()->user()->can('manage_settings') && !auth()->user()->hasRole('Super Admin')) {
            abort(403, 'Unauthorized to manage site settings.');
        }

        $tab = $request->input('tab', 'hero');

        if ($tab === 'hero') {
            $request->validate([
                'desktop_image_file' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
                'mobile_image_file'  => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
                'object_x'           => 'required|integer|min:0|max:100',
                'object_y'           => 'required|integer|min:0|max:100',
                'overlay'            => 'required|integer|min:0|max:100',
                'bottom_overlay'     => 'required|integer|min:0|max:100',
                'pattern'            => 'required|integer|min:0|max:100',
            ]);

            $currentHero = SiteSetting::group('hero')['hero_settings'] ?? SiteSetting::getDefaultHeroSettings();

            $desktopImage = $currentHero['desktop_image'];
            if ($request->hasFile('desktop_image_file')) {
                $desktopImage = $this->optimizeAndSaveImage($request->file('desktop_image_file'), 'hero_desktop_' . time());
            } elseif ($request->filled('preset_desktop_image')) {
                $desktopImage = $request->input('preset_desktop_image');
            }

            $mobileImage = $currentHero['mobile_image'];
            if ($request->hasFile('mobile_image_file')) {
                $mobileImage = $this->optimizeAndSaveImage($request->file('mobile_image_file'), 'hero_mobile_' . time());
            } elseif ($request->filled('preset_mobile_image')) {
                $mobileImage = $request->input('preset_mobile_image');
            }

            $primaryUrl = trim((string) $request->input('primary_button_url', ''));
            $secondaryUrl = trim((string) $request->input('secondary_button_url', ''));
            if (str_starts_with(strtolower($primaryUrl), 'javascript:') || str_starts_with(strtolower($primaryUrl), 'data:')) {
                $primaryUrl = '#';
            }
            if (str_starts_with(strtolower($secondaryUrl), 'javascript:') || str_starts_with(strtolower($secondaryUrl), 'data:')) {
                $secondaryUrl = '#';
            }

            // Parse trust badges from newline/comma separated text
            $trustBadgesRaw = $request->input('trust_badges_raw', '');
            $trustBadges = !empty($trustBadgesRaw)
                ? array_values(array_filter(array_map('trim', preg_split('/[\r\n,]+/', $trustBadgesRaw))))
                : ['Verified Profiles', 'Secure Platform', 'Privacy Protected'];

            $heroData = [
                'desktop_image' => $desktopImage,
                'mobile_image'  => $mobileImage,
                'object_position' => [
                    'x' => (int) $request->input('object_x', 50),
                    'y' => (int) $request->input('object_y', 35),
                ],
                'overlay'               => (int) $request->input('overlay', 60),
                'bottom_overlay'        => (int) $request->input('bottom_overlay', 75),
                'pattern'               => (int) $request->input('pattern', 25),
                'title'                 => trim($request->input('title', '')),
                'subtitle'              => trim($request->input('subtitle', '')),
                'primary_button_text'   => trim($request->input('primary_button_text', '')),
                'primary_button_url'    => $primaryUrl,
                'secondary_button_text' => trim($request->input('secondary_button_text', '')),
                'secondary_button_url'  => $secondaryUrl,
                'trust_badges'          => $trustBadges,
            ];

            SiteSetting::set('hero_settings', $heroData, 'hero', 'Hero Section Configuration');
        } elseif ($tab === 'general') {
            $request->validate([
                'site_name'        => 'required|string|max:100',
                'site_tagline'     => 'nullable|string|max:255',
                'site_logo_file'   => 'nullable|file|mimes:jpg,jpeg,png,webp,svg|max:2048',
                'site_favicon_file'=> 'nullable|file|mimes:png,ico,webp|max:1024',
            ]);

            $currentGeneral = SiteSetting::group('general')['general_settings'] ?? SiteSetting::getDefaultGeneralSettings();
            $logo = $currentGeneral['site_logo'];
            $favicon = $currentGeneral['site_favicon'];

            if ($request->hasFile('site_logo_file')) {
                $file = $request->file('site_logo_file');
                if (strtolower($file->getClientOriginalExtension()) === 'svg') {
                    $svgContent = file_get_contents($file->getRealPath());
                    if (preg_match('/<script|onload|onerror|onclick/i', $svgContent)) {
                        throw \Illuminate\Validation\ValidationException::withMessages(['site_logo_file' => 'The uploaded SVG contains unsafe scripts.']);
                    }
                }
                $logo = $this->optimizeAndSaveImage($file, 'logo_' . time());
            }
            if ($request->hasFile('site_favicon_file')) {
                $favicon = $this->optimizeAndSaveImage($request->file('site_favicon_file'), 'favicon_' . time());
            }

            SiteSetting::set('general_settings', [
                'site_name'    => trim($request->input('site_name')),
                'site_tagline' => trim($request->input('site_tagline')),
                'site_logo'    => $logo,
                'site_favicon' => $favicon,
            ], 'general', 'General Site Configuration');
        } elseif ($tab === 'seo') {
            $request->validate([
                'meta_title'       => 'nullable|string|max:150',
                'meta_description' => 'nullable|string|max:300',
                'meta_keywords'    => 'nullable|string|max:300',
            ]);
            SiteSetting::set('seo_settings', [
                'meta_title'       => trim($request->input('meta_title')),
                'meta_description' => trim($request->input('meta_description')),
                'meta_keywords'    => trim($request->input('meta_keywords')),
            ], 'seo', 'SEO Configuration');
        } elseif ($tab === 'contact') {
            $request->validate([
                'support_email' => 'nullable|email|max:150',
                'phone'         => 'nullable|string|max:30',
                'address'       => 'nullable|string|max:255',
                'working_hours' => 'nullable|string|max:100',
            ]);
            SiteSetting::set('contact_settings', [
                'support_email' => trim($request->input('support_email')),
                'phone'         => trim($request->input('phone')),
                'address'       => trim($request->input('address')),
                'working_hours' => trim($request->input('working_hours')),
            ], 'contact', 'Contact Details');
        } elseif ($tab === 'social') {
            $request->validate([
                'facebook'  => 'nullable|url|max:255',
                'instagram' => 'nullable|url|max:255',
                'twitter'   => 'nullable|url|max:255',
                'youtube'   => 'nullable|url|max:255',
            ]);
            SiteSetting::set('social_settings', [
                'facebook'  => trim($request->input('facebook')),
                'instagram' => trim($request->input('instagram')),
                'twitter'   => trim($request->input('twitter')),
                'youtube'   => trim($request->input('youtube')),
            ], 'social', 'Social Links');
        } elseif ($tab === 'footer') {
            $request->validate([
                'copyright_text' => 'nullable|string|max:255',
                'about_snippet'  => 'nullable|string|max:500',
            ]);
            SiteSetting::set('footer_settings', [
                'copyright_text' => trim($request->input('copyright_text')),
                'about_snippet'  => trim($request->input('about_snippet')),
            ], 'footer', 'Footer Configuration');
        } elseif ($tab === 'payment') {
            $request->validate([
                'active_gateway'          => 'required|in:razorpay,paytm',
                'razorpay_key'            => 'nullable|string|max:120',
                'razorpay_secret'         => 'nullable|string|max:120',
                'razorpay_webhook_secret' => 'nullable|string|max:120',
                'razorpay_mode'           => 'nullable|in:test,live',
                'paytm_mid'               => 'nullable|string|max:120',
                'paytm_merchant_key'      => 'nullable|string|max:120',
                'paytm_website'           => 'nullable|string|max:60',
                'paytm_environment'       => 'nullable|in:staging,production',
            ]);

            $activeGateway = $request->input('active_gateway');
            $currentPayment = SiteSetting::getPaymentSettings();

            $paymentData = [
                'active_gateway'          => $activeGateway,
                'razorpay_key'            => trim($request->input('razorpay_key', $currentPayment['razorpay_key'] ?? '')),
                'razorpay_secret'         => trim($request->input('razorpay_secret', $currentPayment['razorpay_secret'] ?? '')),
                'razorpay_webhook_secret' => trim($request->input('razorpay_webhook_secret', $currentPayment['razorpay_webhook_secret'] ?? '')),
                'razorpay_mode'           => $request->input('razorpay_mode', $currentPayment['razorpay_mode'] ?? 'test'),
                'paytm_mid'               => trim($request->input('paytm_mid', $currentPayment['paytm_mid'] ?? '')),
                'paytm_merchant_key'      => trim($request->input('paytm_merchant_key', $currentPayment['paytm_merchant_key'] ?? '')),
                'paytm_website'           => trim($request->input('paytm_website', $currentPayment['paytm_website'] ?? 'WEBSTAGING')),
                'paytm_environment'       => $request->input('paytm_environment', $currentPayment['paytm_environment'] ?? 'staging'),
            ];

            SiteSetting::set('payment_settings', $paymentData, 'payment', 'Payment Gateway Settings');
            SiteSetting::set('active_payment_gateway', $activeGateway, 'payment', 'Active Payment Gateway');

            $gatewayLabel = $activeGateway === 'razorpay' ? 'Razorpay' : 'Paytm';
            activity()->causedBy(auth()->user())->log("Updated payment settings: Set active gateway to {$gatewayLabel}");

            return redirect()->route('admin.settings.index', ['tab' => 'payment'])
                ->with('success', "Payment gateway settings updated successfully! Active Gateway: {$gatewayLabel}");
        }

        activity()->causedBy(auth()->user())->log("Updated {$tab} site settings");

        return redirect()->route('admin.settings.index', ['tab' => $tab])
            ->with('success', ucfirst($tab) . ' settings updated successfully!');
    }

    /**
     * Optimize uploaded image to .webp if GD supports it, or save directly.
     */
    protected function optimizeAndSaveImage($file, $prefix)
    {
        $directory = public_path('assets/images/settings');
        if (!File::exists($directory)) {
            File::makeDirectory($directory, 0755, true, true);
        }

        $extension = strtolower($file->getClientOriginalExtension());
        $filename = $prefix . '.webp';
        $destinationPath = $directory . '/' . $filename;

        // Attempt WebP conversion via GD if supported and not already webp/svg/ico
        if (in_array($extension, ['jpg', 'jpeg', 'png']) && function_exists('imagewebp')) {
            try {
                $image = null;
                if ($extension === 'jpg' || $extension === 'jpeg') {
                    $image = @imagecreatefromjpeg($file->getRealPath());
                } elseif ($extension === 'png') {
                    $image = @imagecreatefrompng($file->getRealPath());
                    if ($image) {
                        imagepalettetotruecolor($image);
                        imagealphablending($image, true);
                        imagesavealpha($image, true);
                    }
                }

                if ($image && @imagewebp($image, $destinationPath, 85)) {
                    imagedestroy($image);
                    return 'assets/images/settings/' . $filename;
                }
            } catch (\Exception $e) {
                // Fallback to direct move if GD conversion encounters issues
            }
        }

        // Direct fallback move
        $fallbackFilename = $prefix . '.' . $extension;
        $file->move($directory, $fallbackFilename);
        return 'assets/images/settings/' . $fallbackFilename;
    }
}
