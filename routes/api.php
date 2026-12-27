<?php

use App\Http\Controllers\Api\V1\AccountLifecycleController;
use App\Http\Controllers\Api\V1\AppController;
use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\ChatController;
use App\Http\Controllers\Api\V1\CommunityController;
use App\Http\Controllers\Api\V1\CouponController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\FavoriteController;
use App\Http\Controllers\Api\V1\InteractionController;
use App\Http\Controllers\Api\V1\InterestController;
use App\Http\Controllers\Api\V1\LocationController;
use App\Http\Controllers\Api\V1\LookupController;
use App\Http\Controllers\Api\V1\MasterDataController;
use App\Http\Controllers\Api\V1\MatchController;
use App\Http\Controllers\Api\V1\NotificationController;
use App\Http\Controllers\Api\V1\PaymentApiController;
use App\Http\Controllers\Api\V1\ProfileController;
use App\Http\Controllers\Api\V1\ReferralController;
use App\Http\Controllers\Api\V1\ReligionController;
use App\Http\Controllers\Api\V1\SubscriptionController;
use App\Http\Controllers\Api\V1\SuccessStoryController;
use App\Http\Controllers\Api\V1\SupportTicketController;
use App\Http\Controllers\Api\V1\VerificationController;
use App\Http\Controllers\Api\V1\VisitorController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Mobile Application REST API Routes (V1)
|--------------------------------------------------------------------------
*/

Route::prefix('v1')->group(function () {

    // ─── Public Authentication Routes (Hardened OTP & Auth Rate Limits) ───
    Route::middleware('throttle:6,1')->group(function () {
        Route::post('/auth/register', [AuthController::class, 'register']);
        Route::post('/auth/login', [AuthController::class, 'login']);
    });

    Route::middleware('throttle:otp-send')->group(function () {
        Route::post('/auth/otp/send', [AuthController::class, 'sendOtp']);
        Route::post('/auth/send-otp', [AuthController::class, 'sendOtp']);
        Route::post('/auth/resend-otp', [AuthController::class, 'resendOtp']);
        Route::post('/auth/send-registration-otp', [AuthController::class, 'sendRegistrationOtp']);
        Route::post('/auth/forgot-password', [AuthController::class, 'forgotPassword']);
    });

    Route::middleware('throttle:otp-verify')->group(function () {
        Route::post('/auth/otp/verify', [AuthController::class, 'loginWithOtp']);
        Route::post('/auth/login-with-otp', [AuthController::class, 'loginWithOtp']);
        Route::post('/auth/verify-otp', [AuthController::class, 'verifyOtp']);
        Route::post('/auth/verify-registration-otp', [AuthController::class, 'verifyRegistrationOtp']);
        Route::post('/auth/reset-password', [AuthController::class, 'resetPassword']);
        Route::post('/account/reactivate', [AccountLifecycleController::class, 'reactivate']);
    });

    // ─── Public App Settings, FAQs, Static Pages & Contact ───
    Route::get('/app/settings', [AppController::class, 'settings']);
    Route::get('/faqs', [AppController::class, 'faqs']);
    Route::get('/pages/{slug}', [AppController::class, 'page']);
    Route::post('/contact', [AppController::class, 'contact']);

    // ─── SMS DLR Real Time Callback Endpoint ───
    Route::get('/sms/callback', [\App\Http\Controllers\SmsCallbackController::class, 'handleCallback']);

    // ─── Public Coupons Endpoints ───
    Route::get('/coupons', [CouponController::class, 'index']);
    Route::post('/coupons/validate', [CouponController::class, 'validateCoupon']);
    Route::post('/coupons/apply', [CouponController::class, 'validateCoupon']);

    // ─── Photo, Avatar & Chat Attachment Streaming Endpoints (Supports Sanctum Bearer or Signed Query URL) ───
    Route::get('/photos/{id}/stream', [ProfileController::class, 'streamPhoto']);
    Route::get('/users/{id}/profile-photo', [ProfileController::class, 'streamProfilePhoto']);
    Route::get('/chat/attachment/{messageId}', [ChatController::class, 'streamAttachment']);
    Route::get('/conversations/{id}/messages/{messageId}/attachment', [ChatController::class, 'streamAttachment']);

    // ─── Public Payment Gateways, Webhooks & Callbacks ───
    Route::get('/payment/gateways', [PaymentApiController::class, 'gateways']);
    Route::get('/payment/plans', [PaymentApiController::class, 'plans']);
    Route::get('/payment/plans/{slug}', [PaymentApiController::class, 'showPlan']);
    Route::match(['get', 'post'], '/payment/paytm/callback', [PaymentApiController::class, 'paytmApiCallback']);
    Route::post('/payment/razorpay/webhook', [PaymentApiController::class, 'razorpayWebhook']);

    // ─── Public Membership Plans (No API key required) ───
    Route::get('/plans', [SubscriptionController::class, 'plans']);
    Route::get('/plans/{plan}', [SubscriptionController::class, 'showPlan']);

    // ─── Public Referral Program & Code Validation ───
    Route::get('/referrals/program', [ReferralController::class, 'program']);
    Route::get('/referrals/validate/{code}', [ReferralController::class, 'validateCode']);
    Route::post('/referrals/validate', [ReferralController::class, 'validateCode']);

    // ─── Protected Public Master Data, Religion & Community Routes (Requires X-API-KEY header) ───
    Route::middleware('api.key')->group(function () {
        Route::get('/lookups', [LookupController::class, 'index']);
        Route::get('/lookups/{type}', [MasterDataController::class, 'showLookup']);
        Route::get('/success-stories', [SuccessStoryController::class, 'index']);

        Route::get('/countries', [LocationController::class, 'countries']);
        Route::get('/countries/{country}', [LocationController::class, 'showCountry']);

        Route::prefix('locations')->group(function () {
            Route::get('/countries', [LocationController::class, 'countries']);
            Route::get('/states/{country}', [LocationController::class, 'states']);
            Route::get('/cities/{state}', [LocationController::class, 'cities']);
        });

        // ─── Religion & Community Routes ───
        Route::get('/religions', [ReligionController::class, 'index']);
        Route::get('/religions/{religion}', [ReligionController::class, 'show']);
        Route::get('/religions/{religion}/communities', [ReligionController::class, 'communities']);

        Route::get('/communities', [CommunityController::class, 'index']);
        Route::get('/communities/{community}', [CommunityController::class, 'show']);

        // ─── All Master Data Lookup Routes ───
        Route::get('/marital-statuses', [MasterDataController::class, 'maritalStatuses']);
        Route::get('/heights', [MasterDataController::class, 'heights']);
        Route::get('/weights', [MasterDataController::class, 'weights']);
        Route::get('/body-types', [MasterDataController::class, 'bodyTypes']);
        Route::get('/skin-tones', [MasterDataController::class, 'skinTones']);
        Route::get('/disabilities', [MasterDataController::class, 'disabilities']);
        Route::get('/manglik-statuses', [MasterDataController::class, 'manglikStatuses']);
        Route::get('/qualifications', [MasterDataController::class, 'qualifications']);
        Route::get('/education-fields', [MasterDataController::class, 'educationFields']);
        Route::get('/occupations', [MasterDataController::class, 'occupations']);
        Route::get('/industries', [MasterDataController::class, 'industries']);
        Route::get('/income-ranges', [MasterDataController::class, 'incomeRanges']);
        Route::get('/employment-types', [MasterDataController::class, 'employmentTypes']);
        Route::get('/diet-types', [MasterDataController::class, 'dietTypes']);
        Route::get('/languages', [MasterDataController::class, 'languages']);
        Route::get('/mother-tongues', [MasterDataController::class, 'motherTongues']);
        Route::get('/hobbies', [MasterDataController::class, 'hobbies']);
        Route::get('/family-values', [MasterDataController::class, 'familyValues']);
        Route::get('/family-types', [MasterDataController::class, 'familyTypes']);
        Route::get('/family-statuses', [MasterDataController::class, 'familyStatuses']);
        Route::get('/residential-statuses', [MasterDataController::class, 'residentialStatuses']);
        Route::get('/citizenships', [MasterDataController::class, 'citizenships']);
    });

    // ─── Authenticated Mobile App Routes (Sanctum Protected & Account Active) ───
    Route::middleware(['auth:sanctum', 'active', 'last_seen'])->group(function () {

        // Mobile Home Screen Dashboard Stats
        Route::get('/dashboard', [DashboardController::class, 'index']);

        // Authentication & Account Security
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);
        Route::post('/auth/logout-all', [AuthController::class, 'logoutAll']);
        Route::post('/auth/change-password', [AuthController::class, 'changePassword']);

        // Profile & Account Lifecycle Management
        Route::get('/profile', [ProfileController::class, 'me']);
        Route::get('/profile/me', [ProfileController::class, 'me']);
        Route::match(['put', 'patch', 'post'], '/profile', [ProfileController::class, 'update']);
        Route::post('/account/deactivate', [AccountLifecycleController::class, 'deactivate']);
        Route::post('/account/delete/send-otp', [AccountLifecycleController::class, 'sendDeletionOtp'])->middleware('throttle:otp-send');
        Route::post('/account/delete', [AccountLifecycleController::class, 'deleteAccount'])->middleware('throttle:otp-verify');
        Route::delete('/account', [AccountLifecycleController::class, 'deleteAccount'])->middleware('throttle:otp-verify');
        Route::delete('/profile', [AccountLifecycleController::class, 'deleteAccount'])->middleware('throttle:otp-verify');
        Route::post('/profile/delete', [AccountLifecycleController::class, 'deleteAccount'])->middleware('throttle:otp-verify');

        // Sectional Profile Endpoints
        Route::get('/profile/preferences', [ProfileController::class, 'getPreferences']);
        Route::match(['put', 'patch', 'post'], '/profile/preferences', [ProfileController::class, 'updatePreferences']);
        Route::get('/profile/horoscope', [ProfileController::class, 'getHoroscope']);
        Route::match(['put', 'patch', 'post'], '/profile/horoscope', [ProfileController::class, 'updateHoroscope']);
        Route::get('/profile/family', [ProfileController::class, 'getFamily']);
        Route::match(['put', 'patch', 'post'], '/profile/family', [ProfileController::class, 'updateFamily']);
        Route::get('/profile/privacy', [ProfileController::class, 'getPrivacy']);
        Route::match(['put', 'patch', 'post'], '/profile/privacy', [ProfileController::class, 'updatePrivacy']);

        // Profile Photo & Avatar Management APIs
        Route::post('/profile/avatar', [ProfileController::class, 'uploadAvatar']);
        Route::post('/profile/photo', [ProfileController::class, 'uploadAvatar']);
        Route::post('/profile/photo/update', [ProfileController::class, 'uploadAvatar']);
        Route::post('/profile/image', [ProfileController::class, 'uploadAvatar']);
        Route::post('/profile/image/update', [ProfileController::class, 'uploadAvatar']);
        Route::delete('/profile/avatar', [ProfileController::class, 'removeAvatar']);
        Route::delete('/profile/photo', [ProfileController::class, 'removeAvatar']);
        Route::delete('/profile/image', [ProfileController::class, 'removeAvatar']);

        // Gallery Photos & Primary Photo (Real Mobile App Uploads)
        Route::post('/profile/photos', [ProfileController::class, 'uploadPhoto']);
        Route::post('/profile/photos/batch', [ProfileController::class, 'batchUploadPhotos']);
        Route::delete('/profile/photos/{id}', [ProfileController::class, 'deletePhoto']);
        Route::patch('/profile/photos/{id}/primary', [ProfileController::class, 'setPrimaryPhoto']);
        Route::post('/profile/photos/{id}/primary', [ProfileController::class, 'setPrimaryPhoto']);

        // View Other Profile & Contact Access
        Route::get('/profiles/{id}', [ProfileController::class, 'show']);
        Route::get('/profiles/{id}/contact', [ProfileController::class, 'getContact']);

        // Profile Verification (KYC / Trust Badge)
        Route::get('/verification/status', [VerificationController::class, 'status']);
        Route::post('/verification/submit', [VerificationController::class, 'submit']);
        Route::post('/verification/upload', [VerificationController::class, 'submit']);

        // Profile Visitors ("Who Viewed My Profile")
        Route::get('/visitors', [VisitorController::class, 'index']);
        Route::delete('/visitors', [VisitorController::class, 'clear']);

        // Smart Matches & Search
        Route::get('/matches', [MatchController::class, 'index']);
        Route::get('/matches/new', [MatchController::class, 'newMatches']);
        Route::get('/matches/near-me', [MatchController::class, 'nearMe']);
        Route::get('/matches/verified', [MatchController::class, 'verifiedMatches']);
        Route::get('/matches/mutual', [MatchController::class, 'mutualMatches']);
        Route::get('/matches/premium', [MatchController::class, 'premiumMatches']);
        Route::get('/matches/search', [MatchController::class, 'search']);
        Route::get('/search', [MatchController::class, 'search']);
        Route::post('/search', [MatchController::class, 'search']);

        // Express Interests (Connect Requests)
        Route::get('/interests', [InterestController::class, 'index']);
        Route::post('/interests', [InterestController::class, 'store']);
        Route::post('/interests/{userId}', [InterestController::class, 'store']);
        Route::put('/interests/{id}', [InterestController::class, 'update']);
        Route::patch('/interests/{id}', [InterestController::class, 'update']);
        Route::delete('/interests/{id}', [InterestController::class, 'destroy']);
        Route::post('/interests/{id}/accept', [InterestController::class, 'accept']);
        Route::post('/interests/{id}/reject', [InterestController::class, 'reject']);
        Route::post('/interests/{id}/decline', [InterestController::class, 'reject']);

        // Shortlists / Favorites
        Route::get('/favorites', [FavoriteController::class, 'index']);
        Route::post('/favorites/{userId}', [FavoriteController::class, 'toggle']);

        // Realtime Chat & Messaging
        Route::get('/conversations', [ChatController::class, 'conversations']);
        Route::post('/conversations', [ChatController::class, 'startConversation']);
        Route::post('/conversations/start', [ChatController::class, 'startConversation']);
        Route::get('/conversations/unread-count', [ChatController::class, 'unreadCount']);
        Route::get('/conversations/{id}/messages', [ChatController::class, 'messages']);
        Route::post('/conversations/{id}/messages', [ChatController::class, 'send']);
        Route::delete('/conversations/{id}/messages/{messageId}', [ChatController::class, 'deleteMessage']);
        Route::delete('/chat/messages/{id}', [ChatController::class, 'deleteMessage']);
        Route::post('/conversations/{id}/typing', [ChatController::class, 'typing']);
        Route::put('/conversations/{id}/read', [ChatController::class, 'markAsRead']);
        Route::post('/conversations/{id}/read', [ChatController::class, 'markAsRead']);
        Route::delete('/conversations/{id}', [ChatController::class, 'deleteConversation']);
        Route::post('/chat/send', [ChatController::class, 'sendMessageToUser']);

        // Notifications & Push Tokens
        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
        Route::put('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);
        Route::delete('/notifications/{id}', [NotificationController::class, 'destroy']);
        Route::delete('/notifications', [NotificationController::class, 'clearAll']);
        Route::post('/users/fcm-token', [NotificationController::class, 'updateFcmToken']);
        Route::post('/notifications/fcm-token', [NotificationController::class, 'updateFcmToken']);

        // ─── Payment Gateway APIs (Paytm & Razorpay) ──────────────────────────
        Route::prefix('payment')->group(function () {
            Route::get('/active-subscription', [PaymentApiController::class, 'activeSubscription']);
            Route::get('/history',             [PaymentApiController::class, 'history']);
            Route::get('/status/{orderId}',    [PaymentApiController::class, 'universalOrderStatus']);

            // Paytm PG APIs
            Route::prefix('paytm')->group(function () {
                Route::post('/initiate', [PaymentApiController::class, 'initiatePaytm']);
                Route::post('/status',   [PaymentApiController::class, 'checkPaytmStatus']);
                Route::post('/verify',   [PaymentApiController::class, 'verifyPaytmPayment']);
            });

            // Razorpay PG APIs
            Route::prefix('razorpay')->group(function () {
                Route::post('/order',          [PaymentApiController::class, 'createRazorpayOrder']);
                Route::post('/verify',         [PaymentApiController::class, 'verifyRazorpayPayment']);
                Route::get('/order/{orderId}', [PaymentApiController::class, 'fetchRazorpayOrder']);
                Route::middleware('admin')->group(function () {
                    Route::post('/capture',    [PaymentApiController::class, 'captureRazorpayPayment']);
                    Route::post('/refund',     [PaymentApiController::class, 'refundRazorpayPayment']);
                });
            });
        });

        // ─── Subscriptions & Backward Compatibility Aliases ───────────────────
        Route::prefix('subscriptions')->group(function () {
            Route::get('/plans',             [SubscriptionController::class, 'plans']);
            Route::get('/current',           [SubscriptionController::class, 'current']);
            Route::get('/history',           [PaymentApiController::class, 'history']);
            Route::post('/checkout',         [SubscriptionController::class, 'checkout']);
            Route::post('/verify-payment',   [SubscriptionController::class, 'verifyPayment']);
            Route::post('/paytm/initiate',   [PaymentApiController::class, 'initiatePaytm']);
            Route::post('/paytm/status',     [PaymentApiController::class, 'checkPaytmStatus']);
            Route::post('/paytm/verify',     [PaymentApiController::class, 'verifyPaytmPayment']);
        });
        Route::post('/plans/paytm/initiate', [PaymentApiController::class, 'initiatePaytm']);

        // ─── Referrals (Invite Friends & 2-Days Free Trial) ───
        Route::get('/referrals',         [ReferralController::class, 'index']);
        Route::get('/referral/summary',  [ReferralController::class, 'index']);
        Route::post('/referrals/apply',  [ReferralController::class, 'apply']);

        // Support Tickets & Helpdesk
        Route::get('/support-tickets', [SupportTicketController::class, 'index']);
        Route::post('/support-tickets', [SupportTicketController::class, 'store']);
        Route::get('/support-tickets/{id}', [SupportTicketController::class, 'show']);
        Route::post('/support-tickets/{id}/reply', [SupportTicketController::class, 'reply']);
        Route::patch('/support-tickets/{id}/close', [SupportTicketController::class, 'close']);
        Route::post('/support-tickets/{id}/close', [SupportTicketController::class, 'close']);

        // Safety, Blocking & Reporting
        Route::get('/blocked-users', [InteractionController::class, 'blockedUsers']);
        Route::get('/users/blocked', [InteractionController::class, 'blockedUsers']);
        Route::post('/users/{userId}/block', [InteractionController::class, 'block']);
        Route::delete('/users/{userId}/block', [InteractionController::class, 'unblock']);
        Route::post('/reports', [InteractionController::class, 'report']);
        Route::post('/users/{userId}/report', [InteractionController::class, 'reportUser']);

        // User Story Submission
        Route::post('/success-stories', [AppController::class, 'storeSuccessStory']);

        // Religion & Community Management (Admin Only)
        Route::middleware('admin')->group(function () {
            Route::post('/religions', [ReligionController::class, 'store']);
            Route::put('/religions/{id}', [ReligionController::class, 'update']);
            Route::delete('/religions/{id}', [ReligionController::class, 'destroy']);

            Route::post('/communities', [CommunityController::class, 'store']);
            Route::put('/communities/{id}', [CommunityController::class, 'update']);
            Route::delete('/communities/{id}', [CommunityController::class, 'destroy']);
        });
    });
});

// ─── Direct Aliases (Without /v1 Prefix) ──────────────────────────────────
Route::middleware(['auth:sanctum', 'active', 'last_seen'])->group(function () {
    Route::post('/profile/avatar', [ProfileController::class, 'uploadAvatar']);
    Route::post('/profile/photo', [ProfileController::class, 'uploadAvatar']);
    Route::post('/profile/photo/update', [ProfileController::class, 'uploadAvatar']);
    Route::post('/profile/image', [ProfileController::class, 'uploadAvatar']);
    Route::post('/profile/image/update', [ProfileController::class, 'uploadAvatar']);
    Route::delete('/profile/avatar', [ProfileController::class, 'removeAvatar']);
    Route::delete('/profile/photo', [ProfileController::class, 'removeAvatar']);
    Route::delete('/profile/image', [ProfileController::class, 'removeAvatar']);
});
