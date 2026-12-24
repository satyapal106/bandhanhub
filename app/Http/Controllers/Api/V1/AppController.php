<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Models\SuccessStory;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class AppController extends Controller
{
    /**
     * Get Public App Settings & Metadata
     * GET /api/v1/app/settings
     */
    public function settings(): JsonResponse
    {
        $site = SiteSetting::group('site') ?? [];
        $hero = SiteSetting::group('hero')['hero_settings'] ?? SiteSetting::getDefaultHeroSettings();
        $paymentGateways = SiteSetting::group('payment_gateways') ?? [];

        return response()->json([
            'status' => true,
            'data'   => [
                'app_name'          => $site['site_name'] ?? config('app.name', 'BandhanHub'),
                'tagline'           => $site['site_tagline'] ?? 'Find Your Perfect Soulmate',
                'contact_email'     => $site['contact_email'] ?? 'info@bandhanhub.in',
                'contact_phone'     => $site['contact_phone'] ?? '+91 9118045094',
                'whatsapp_number'   => $site['whatsapp_number'] ?? null,
                'address'           => $site['site_address'] ?? null,
                'currency'          => 'INR',
                'currency_symbol'   => '₹',
                'hero'              => $hero,
                'social_links'      => [
                    'facebook'  => $site['facebook_url'] ?? null,
                    'instagram' => $site['instagram_url'] ?? null,
                    'twitter'   => $site['twitter_url'] ?? null,
                    'youtube'   => $site['youtube_url'] ?? null,
                ],
                'gateways'          => [
                    'paytm_enabled'    => (bool) ($paymentGateways['paytm_active'] ?? true),
                    'razorpay_enabled' => (bool) ($paymentGateways['razorpay_active'] ?? true),
                ],
            ],
        ]);
    }

    /**
     * Get Frequently Asked Questions (FAQs)
     * GET /api/v1/faqs
     */
    public function faqs(): JsonResponse
    {
        $faqs = [
            [
                'category' => 'Getting Started',
                'question' => 'How do I create a profile on BandhanHub?',
                'answer'   => 'You can easily sign up by entering your basic information, mobile number with OTP verification, and creating a strong password.',
            ],
            [
                'category' => 'Profile & Privacy',
                'question' => 'Who can see my photos and contact details?',
                'answer'   => 'You have 100% control over your privacy settings. You can choose whether your photos and contact details are visible to all members, only approved interests, or premium members.',
            ],
            [
                'category' => 'Profile Verification',
                'question' => 'How does profile verification work?',
                'answer'   => 'Profiles can be verified by completing mobile OTP verification and submitting a valid Government ID or live selfie. Verified profiles receive a trust badge and higher visibility.',
            ],
            [
                'category' => 'Memberships & Payments',
                'question' => 'What payment methods are supported for premium plans?',
                'answer'   => 'We accept UPI (Google Pay, PhonePe, Paytm), Credit/Debit cards, Net Banking, and Paytm Wallets via secure Razorpay and Paytm gateways.',
            ],
            [
                'category' => 'Safety & Support',
                'question' => 'How do I report or block a suspicious member?',
                'answer'   => 'On any profile or chat screen, tap the options menu to block or report the member. Our moderation team reviews all reports promptly.',
            ],
        ];

        return response()->json([
            'status' => true,
            'data'   => [
                'count' => count($faqs),
                'faqs'  => $faqs,
            ],
        ]);
    }

    /**
     * Get Static Content Page (Terms, Privacy, About, Refund)
     * GET /api/v1/pages/{slug}
     */
    public function page(string $slug): JsonResponse
    {
        $pages = [
            'terms' => [
                'title'        => 'Terms and Conditions',
                'last_updated' => '2026-01-01',
                'content'      => 'Welcome to BandhanHub. By using our platform, you agree to comply with our community guidelines, accurate profile representation, and applicable laws.',
            ],
            'privacy' => [
                'title'        => 'Privacy Policy',
                'last_updated' => '2026-01-01',
                'content'      => 'Your privacy is paramount. We implement industry-standard encryption, strict visibility controls, and never share your confidential details with unauthorized third parties.',
            ],
            'about' => [
                'title'        => 'About BandhanHub',
                'last_updated' => '2026-01-01',
                'content'      => 'BandhanHub is a premier matchmaking and matrimonial platform dedicated to connecting singles and families for lifelong matrimonial bonds.',
            ],
            'refund-policy' => [
                'title'        => 'Refund and Cancellation Policy',
                'last_updated' => '2026-01-01',
                'content'      => 'Membership subscriptions are activated instantly. For any payment disputes or billing inquiries, please raise a support ticket or contact our support desk.',
            ],
            'child-safety' => [
                'title'        => 'Child Safety Standards',
                'last_updated' => '2026-12-11',
                'content'      => 'BandhanHub - Matrimony, developed by SAYYAD AMIR ISHRAT, enforces a strict zero-tolerance policy against Child Sexual Abuse and Exploitation (CSAE) and CSAM. Users must be 18+. Report concerns in-app or contact info@bandhanhub.in / +91 9118045094.',
            ],
        ];

        if (!isset($pages[$slug])) {
            return response()->json([
                'status'  => false,
                'message' => 'Page not found.',
            ], 404);
        }

        return response()->json([
            'status' => true,
            'data'   => $pages[$slug],
        ]);
    }

    /**
     * Submit Contact / Support Inquiry
     * POST /api/v1/contact
     */
    public function contact(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'name'    => 'required|string|max:100',
            'email'   => 'required|email|max:150',
            'phone'   => 'nullable|string|max:20',
            'subject' => 'required|string|max:200',
            'message' => 'required|string|max:2000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation Error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        return response()->json([
            'status'  => true,
            'message' => 'Thank you for reaching out to BandhanHub! Our support team will get in touch with you shortly.',
        ]);
    }

    /**
     * Submit User Success Story (Authenticated)
     * POST /api/v1/success-stories
     */
    public function storeSuccessStory(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'partner_id'    => 'nullable|exists:users,id',
            'title'         => 'required|string|max:200',
            'story'         => 'required|string|max:5000',
            'city'          => 'nullable|string|max:100',
            'marriage_date' => 'required|date|before_or_equal:today',
            'couple_photo'  => 'nullable|image|mimes:jpeg,jpg,png,webp|max:5120',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status'  => false,
                'message' => 'Validation Error',
                'errors'  => $validator->errors(),
            ], 422);
        }

        /** @var User $user */
        $user = $request->user();

        $photoPath = null;
        if ($request->hasFile('couple_photo')) {
            $photoPath = $request->file('couple_photo')->store('success_stories', 'public');
        }

        $story = SuccessStory::create([
            'user_one_id'   => $user->id,
            'user_two_id'   => $request->partner_id,
            'title'         => $request->title,
            'story'         => $request->story,
            'city'          => $request->city,
            'marriage_date' => $request->marriage_date,
            'couple_photo'  => $photoPath,
            'is_published'  => false,
            'is_featured'   => false,
        ]);

        return response()->json([
            'status'  => true,
            'message' => 'Congratulations! Your success story has been submitted and will be published after quick moderation review.',
            'data'    => [
                'story' => $story,
            ],
        ], 201);
    }
}
