<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\MatchController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SearchController;
use App\Http\Controllers\InterestController;
use App\Http\Controllers\ChatController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\VisitorController;
use App\Http\Controllers\BlockController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\SupportTicketController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminProfileController;
use App\Http\Controllers\Admin\AdminComplaintController;
use App\Http\Controllers\Admin\AdminUserController;
use App\Http\Controllers\Admin\AdminStoryController;
use App\Http\Controllers\Admin\AdminPlanController;
use App\Http\Controllers\Admin\AdminCouponController;
use App\Http\Controllers\Admin\AdminReferralController;
use App\Http\Controllers\Admin\AdminSubscriptionController;
use App\Http\Controllers\Admin\RoleController;
use App\Http\Controllers\Admin\CountryController;
use App\Http\Controllers\Admin\StateController;
use App\Http\Controllers\Admin\CityController;
use App\Http\Controllers\Admin\ReligionController;
use App\Http\Controllers\Admin\CommunityController;
use App\Http\Controllers\Admin\AdminSiteSettingController;

use App\Http\Controllers\Admin\MaritalStatusController;
use App\Http\Controllers\Admin\HeightController;
use App\Http\Controllers\Admin\WeightController;
use App\Http\Controllers\Admin\BodyTypeController;
use App\Http\Controllers\Admin\SkinToneController;
use App\Http\Controllers\Admin\DisabilityController;
use App\Http\Controllers\Admin\ManglikStatusController;

use App\Http\Controllers\Admin\QualificationController;
use App\Http\Controllers\Admin\EducationFieldController;
use App\Http\Controllers\Admin\OccupationController;
use App\Http\Controllers\Admin\IndustryController;
use App\Http\Controllers\Admin\IncomeRangeController;
use App\Http\Controllers\Admin\EmploymentTypeController;

use App\Http\Controllers\Admin\DietTypeController;
use App\Http\Controllers\Admin\LanguageController;
use App\Http\Controllers\Admin\MotherTongueController;
use App\Http\Controllers\Admin\HobbyController;

use App\Http\Controllers\Admin\FamilyValueController;
use App\Http\Controllers\Admin\FamilyTypeController;
use App\Http\Controllers\Admin\FamilyStatusController;
use App\Http\Controllers\Admin\ResidentialStatusController;
use App\Http\Controllers\Admin\CitizenshipController;

use App\Http\Controllers\LocationController;
use App\Http\Controllers\WebhookController;

// ─── Payment Webhook & Callback Endpoints ─────────────────────────────────
Route::post('/webhook/razorpay', [WebhookController::class, 'handleRazorpay'])->name('webhook.razorpay');

// ─── Public Referral Invite Landing Link ──────────────────────────────────
Route::get('/r/{code}', [AuthController::class, 'referralLanding'])->name('referral.landing');
Route::match(['get', 'post'], '/subscription/paytm/callback', [SubscriptionController::class, 'paytmCallback'])->name('subscription.paytm.callback');
Route::match(['get', 'post'], '/subscription/paytm/status/{orderId?}', [SubscriptionController::class, 'checkPaytmStatus'])->name('subscription.paytm.status');
Route::match(['get', 'post'], '/subscription/razorpay/status/{orderId?}', [SubscriptionController::class, 'checkRazorpayStatus'])->name('subscription.razorpay.status');
Route::match(['get', 'post'], '/subscription/success', [SubscriptionController::class, 'success'])->name('subscription.success');
Route::get('/subscription/failed', [SubscriptionController::class, 'failed'])->name('subscription.failed');

// ─── SEO, Sitemap & AI Agent Discovery Routes ─────────────────────────────────
Route::get('/sitemap.xml', function () {
    $pages = [
        ['loc' => url('/'), 'priority' => '1.0', 'changefreq' => 'daily'],
        ['loc' => url('/about'), 'priority' => '0.8', 'changefreq' => 'monthly'],
        ['loc' => url('/membership'), 'priority' => '0.9', 'changefreq' => 'weekly'],
        ['loc' => url('/success-stories'), 'priority' => '0.8', 'changefreq' => 'weekly'],
        ['loc' => url('/search'), 'priority' => '0.8', 'changefreq' => 'daily'],
        ['loc' => url('/faq'), 'priority' => '0.7', 'changefreq' => 'monthly'],
        ['loc' => url('/help'), 'priority' => '0.7', 'changefreq' => 'monthly'],
        ['loc' => url('/contact'), 'priority' => '0.7', 'changefreq' => 'monthly'],
        ['loc' => url('/privacy-policy'), 'priority' => '0.5', 'changefreq' => 'yearly'],
        ['loc' => url('/terms'), 'priority' => '0.5', 'changefreq' => 'yearly'],
        ['loc' => url('/child-safety-standards'), 'priority' => '0.5', 'changefreq' => 'yearly'],
    ];
    $lastmod = now()->toAtomString();
    $xml = "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n";
    $xml .= "<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\">\n";
    foreach ($pages as $p) {
        $xml .= "  <url>\n";
        $xml .= "    <loc>" . htmlspecialchars($p['loc'], ENT_XML1) . "</loc>\n";
        $xml .= "    <lastmod>{$lastmod}</lastmod>\n";
        $xml .= "    <changefreq>{$p['changefreq']}</changefreq>\n";
        $xml .= "    <priority>{$p['priority']}</priority>\n";
        $xml .= "  </url>\n";
    }
    $xml .= "</urlset>\n";

    return response($xml, 200)->header('Content-Type', 'application/xml; charset=utf-8');
})->name('sitemap');

Route::get('/llms.txt', function () {
    $path = base_path('llms.txt');
    if (file_exists($path)) {
        return response()->file($path, ['Content-Type' => 'text/markdown; charset=utf-8']);
    }
    abort(404);
})->name('llms.txt');

foreach ([
    '/.well-known/mcp/server-card.json' => 'mcp.server-card',
    '/.well-known/mcp.json'             => 'mcp.card-alias',
] as $mcpUri => $mcpRouteName) {
    Route::get($mcpUri, function () {
        foreach ([
            base_path('.well-known/mcp/server-card.json'),
            public_path('.well-known/mcp/server-card.json'),
        ] as $path) {
            if (file_exists($path)) {
                return response()->file($path, [
                    'Content-Type'                => 'application/json; charset=utf-8',
                    'Access-Control-Allow-Origin' => '*',
                ]);
            }
        }

        // Fallback so /.well-known/mcp/server-card.json still serves SEP-1649 JSON even if dotfiles are skipped on deploy
        return response()->json([
            '$schema' => 'https://modelcontextprotocol.io/schemas/server-card/v1.0.json',
            'version' => '1.0',
            'protocolVersion' => '2025-06-18',
            'serverInfo' => [
                'name' => 'bandhanhub',
                'title' => 'BandhanHub Matrimony',
                'version' => '1.0.0',
                'description' => 'Public discovery and information card for BandhanHub matrimonial platform (Sai Group).',
                'homepage' => 'https://bandhanhub.in',
                'contact' => ['email' => 'info@bandhanhub.in', 'telephone' => '+91-9118045094'],
            ],
            'transport' => ['type' => 'streamable-http', 'endpoint' => 'https://bandhanhub.in/api/v1'],
            'capabilities' => [
                'tools' => ['listChanged' => false],
                'resources' => ['subscribe' => false, 'listChanged' => false],
                'prompts' => ['listChanged' => false],
            ],
            'prompts' => [],
            'resources' => [
                ['uri' => 'https://bandhanhub.in/llms.txt', 'name' => 'BandhanHub LLMs Guide', 'mimeType' => 'text/markdown'],
                ['uri' => 'https://bandhanhub.in/sitemap.xml', 'name' => 'BandhanHub Sitemap', 'mimeType' => 'application/xml'],
            ],
            'tools' => [
                ['name' => 'list_membership_plans', 'description' => 'Retrieve public BandhanHub membership plans, pricing, and included features.', 'inputSchema' => ['type' => 'object', 'properties' => new \stdClass(), 'additionalProperties' => false]],
                ['name' => 'get_faqs', 'description' => 'Retrieve frequently asked questions about BandhanHub registration, verification, and privacy.', 'inputSchema' => ['type' => 'object', 'properties' => new \stdClass(), 'additionalProperties' => false]],
                ['name' => 'get_contact_info', 'description' => 'Get official BandhanHub customer support phone number, email address, and legal page URLs.', 'inputSchema' => ['type' => 'object', 'properties' => new \stdClass(), 'additionalProperties' => false]],
            ],
        ], 200, ['Access-Control-Allow-Origin' => '*']);
    })->name($mcpRouteName);
}

// ─── Public Pages ────────────────────────────────────────────────────────────
Route::get('/',               [HomeController::class, 'index'])->name('home');
Route::get('/about',          [HomeController::class, 'about'])->name('about');
Route::get('/contact',        [HomeController::class, 'contact'])->name('contact');
Route::get('/success-stories',[HomeController::class, 'successStories'])->name('success-stories');
Route::get('/faq',            [HomeController::class, 'faq'])->name('faq');
Route::get('/privacy-policy',         [HomeController::class, 'privacy'])->name('privacy');
Route::get('/terms',                  [HomeController::class, 'terms'])->name('terms');
Route::get('/child-safety-standards', [HomeController::class, 'childSafety'])->name('child-safety');
Route::get('/child-safety',           [HomeController::class, 'childSafety'])->name('child-safety.alias');
Route::get('/help',                   [HomeController::class, 'help'])->name('help');
Route::get('/membership',     [SubscriptionController::class, 'membership'])->name('membership');
Route::get('/search',         [SearchController::class, 'index'])->name('search');

// ─── Location API Routes ──────────────────────────────────────────────────────
Route::get('/locations/countries', [LocationController::class, 'countries'])->name('locations.countries');
Route::get('/locations/states/{country}', [LocationController::class, 'states'])->name('locations.states');
Route::get('/locations/cities/{state}', [LocationController::class, 'cities'])->name('locations.cities');

// ─── Auth Routes ─────────────────────────────────────────────────────────────
Route::middleware('guest')->group(function () {
    Route::get('/login',             [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login',            [AuthController::class, 'login'])->name('login.post')->middleware('throttle:login');
    Route::post('/login/send-otp',   [AuthController::class, 'sendLoginOtp'])->name('login.send-otp')->middleware('throttle:otp-send');
    Route::post('/login/verify-otp', [AuthController::class, 'verifyLoginOtp'])->name('login.verify-otp')->middleware('throttle:otp-verify');
    Route::post('/login/reactivate', [AuthController::class, 'reactivateLoginAccount'])->name('login.reactivate')->middleware('throttle:otp-verify');
    Route::get('/register',          [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register',         [AuthController::class, 'register'])->name('register.post')->middleware('throttle:register');
    Route::post('/register/send-otp',   [AuthController::class, 'sendRegistrationOtp'])->name('register.send-otp')->middleware('throttle:otp-send');
    Route::post('/register/verify-otp', [AuthController::class, 'verifyRegistrationOtp'])->name('register.verify-otp')->middleware('throttle:otp-verify');

    Route::get('/forgot-password',          [AuthController::class, 'showForgotPassword'])->name('password.request');
    Route::post('/forgot-password',         [AuthController::class, 'sendResetLink'])->name('password.email')->middleware('throttle:password-reset');
    Route::get('/reset-password/{token}',   [AuthController::class, 'showResetPassword'])->name('password.reset');
    Route::post('/reset-password',          [AuthController::class, 'resetPassword'])->name('password.update');
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

// Photo Streaming (Authenticated session OR valid relative signed URL for public discovery cards)
Route::get('/photos/{id}/stream', [ProfileController::class, 'streamPhoto'])->name('photos.stream');
Route::get('/user/{id}/profile-photo', [ProfileController::class, 'streamProfilePhoto'])->name('photos.profile');

// ─── Authenticated User Routes ────────────────────────────────────────────────
Route::middleware('auth')->group(function () {

    // Profile View (Authenticated Only)
    Route::get('/profile/{public_id}', [ProfileController::class, 'show'])->name('profile.show');

    // Dashboard & Matches
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/matches',   [MatchController::class, 'index'])->name('matches.index');

    // Profile Management
    Route::prefix('my-profile')->name('profile.')->group(function () {
        Route::get('/',             [ProfileController::class, 'edit'])->name('edit');
        Route::post('/photo/update',[ProfileController::class, 'updateProfilePhoto'])->name('photo.update');
        Route::post('/photo/remove',[ProfileController::class, 'removeProfilePhoto'])->name('photo.remove');
        Route::patch('/basic',      [ProfileController::class, 'updateBasic'])->name('update.basic');
        Route::patch('/education',  [ProfileController::class, 'updateEducation'])->name('update.education');
        Route::patch('/family',     [ProfileController::class, 'updateFamily'])->name('update.family');
        Route::patch('/preferences',[ProfileController::class, 'updatePreferences'])->name('update.preferences');
        Route::patch('/horoscope',  [ProfileController::class, 'updateHoroscope'])->name('update.horoscope');
        Route::get('/photos',       [ProfileController::class, 'photos'])->name('photos');
        Route::post('/photos',      [ProfileController::class, 'uploadPhoto'])->name('photos.upload');
        Route::delete('/photos/{id}',[ProfileController::class, 'deletePhoto'])->name('photos.delete');
        Route::match(['patch', 'post'], '/photos/{id}/primary', [ProfileController::class, 'setPrimaryPhoto'])->name('photos.primary');
        Route::post('/account/deactivate', [ProfileController::class, 'deactivateAccount'])->name('account.deactivate');
        Route::post('/account/delete/send-otp', [ProfileController::class, 'sendDeletionOtp'])->name('account.delete.send-otp')->middleware('throttle:otp-send');
        Route::post('/account/delete', [ProfileController::class, 'deleteAccount'])->name('account.delete')->middleware('throttle:otp-verify');
    });

    // Inbox & Interests
    Route::get('/inbox', [InterestController::class, 'received'])->name('inbox.index');
    Route::prefix('interests')->name('interests.')->group(function () {
        Route::get('/received', [InterestController::class, 'received'])->name('received');
        Route::get('/sent',     [InterestController::class, 'sent'])->name('sent');
        Route::get('/accepted', [InterestController::class, 'accepted'])->name('accepted');
        Route::get('/declined', [InterestController::class, 'declined'])->name('declined');
        Route::post('/{id}/send',    [InterestController::class, 'send'])->name('send');
        Route::patch('/{id}/accept', [InterestController::class, 'accept'])->name('accept');
        Route::patch('/{id}/reject', [InterestController::class, 'reject'])->name('reject');
        Route::delete('/{id}',       [InterestController::class, 'withdraw'])->name('withdraw');
    });

    // Chat
    Route::prefix('chat')->name('chat.')->group(function () {
        Route::get('/',                          [ChatController::class, 'index'])->name('index');
        Route::get('/{id}',                      [ChatController::class, 'conversation'])->name('conversation');
        Route::post('/{id}/send',                [ChatController::class, 'send'])->name('send');
        Route::get('/{id}/messages',             [ChatController::class, 'fetchMessages'])->name('messages');
        Route::get('/attachment/{id}',          [ChatController::class, 'streamAttachment'])->name('attachment');
    });

    // Favorites
    Route::get('/favorites',            [FavoriteController::class, 'index'])->name('favorites.index');
    Route::post('/favorites/{id}/toggle',[FavoriteController::class, 'toggle'])->name('favorites.toggle');

    // Visitors
    Route::get('/visitors', [VisitorController::class, 'index'])->name('visitors.index');

    // Notifications
    Route::prefix('notifications')->name('notifications.')->group(function () {
        Route::get('/',                    [NotificationController::class, 'index'])->name('index');
        Route::patch('/{id}/read',         [NotificationController::class, 'markRead'])->name('read');
        Route::patch('/mark-all-read',     [NotificationController::class, 'markAllRead'])->name('read.all');
        Route::get('/unread',              [NotificationController::class, 'getUnread'])->name('unread');
    });


    // Subscription
    Route::prefix('subscription')->name('subscription.')->group(function () {
        Route::get('/',             [SubscriptionController::class, 'index'])->name('index');
        Route::get('/payment-status', [SubscriptionController::class, 'statusCheckPage'])->name('status.check');
        Route::match(['get', 'post'], '/checkout', [SubscriptionController::class, 'checkout'])->name('checkout');
        Route::post('/razorpay/initiate', [SubscriptionController::class, 'razorpayInitiate'])->name('razorpay.initiate');
        Route::post('/razorpay/verify', [SubscriptionController::class, 'razorpayVerify'])->name('razorpay.verify');
        Route::match(['get', 'post'], '/paytm/initiate', [SubscriptionController::class, 'initiatePaytm'])->name('paytm.initiate');
        Route::post('/activate',    [SubscriptionController::class, 'activate'])->name('activate'); // test only
    });
    Route::get('/dashboard/payment-status', [SubscriptionController::class, 'statusCheckPage']);

    // Block & Report
    Route::post('/block/{id}',   [BlockController::class, 'block'])->name('block.user');
    Route::delete('/block/{id}', [BlockController::class, 'unblock'])->name('unblock.user');
    Route::post('/report/{id}',  [ReportController::class, 'report'])->name('report.user');

    // Support Tickets (Helpdesk)
    Route::prefix('support-tickets')->name('support.tickets.')->group(function () {
        Route::get('/',             [SupportTicketController::class, 'index'])->name('index');
        Route::get('/create',       [SupportTicketController::class, 'create'])->name('create');
        Route::post('/',            [SupportTicketController::class, 'store'])->name('store');
        Route::get('/{id}',         [SupportTicketController::class, 'show'])->name('show');
    });
});

// ─── Admin Panel ──────────────────────────────────────────────────────────────
Route::prefix('admin')->name('admin.')->middleware(['auth', 'admin'])->group(function () {
    Route::get('/',         [AdminDashboardController::class, 'index'])->name('dashboard');

    // Admin Profile
    Route::get('/profile',          [AdminProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profile',          [AdminProfileController::class, 'update'])->name('profile.update');
    Route::put('/profile/password', [AdminProfileController::class, 'updatePassword'])->name('profile.password');

    // Site Settings / CMS
    Route::get('/settings',  [AdminSiteSettingController::class, 'index'])->name('settings.index');
    Route::post('/settings', [AdminSiteSettingController::class, 'update'])->name('settings.update');

    // User Management
    Route::prefix('users')->name('users.')->group(function () {
        Route::get('/',             [AdminUserController::class, 'index'])->name('index');
        Route::get('/create',       [AdminUserController::class, 'create'])->name('create');
        Route::post('/',            [AdminUserController::class, 'store'])->name('store');
        Route::get('/{id}',         [AdminUserController::class, 'show'])->name('show');
        Route::get('/{id}/edit',    [AdminUserController::class, 'edit'])->name('edit');
        Route::put('/{id}',         [AdminUserController::class, 'update'])->name('update');
        Route::patch('/{id}/active', [AdminUserController::class, 'toggleActive'])->name('toggle-active');
        Route::patch('/{id}/verify', [AdminUserController::class, 'toggleVerified'])->name('toggle-verified');
        Route::delete('/{id}',       [AdminUserController::class, 'destroy'])->name('destroy');
        
        // Module 9 New Routes
        Route::post('/bulk-action',  [AdminUserController::class, 'bulkAction'])->name('bulk-action');
        Route::patch('/{id}/fake',   [AdminUserController::class, 'toggleFake'])->name('toggle-fake');
        Route::post('/{id}/note',    [AdminUserController::class, 'addNote'])->name('add-note');
        Route::patch('/{id}/status', [AdminUserController::class, 'changeStatus'])->name('change-status');
        Route::post('/restrictions/lift-ban', [AdminUserController::class, 'liftBanByPhone'])->name('lift-ban');
    });




    // Subscriptions
    Route::prefix('subscriptions')->name('subscriptions.')->group(function () {
        Route::get('/',              [AdminSubscriptionController::class, 'index'])->name('index');
        Route::get('/status-check',  [AdminSubscriptionController::class, 'statusPage'])->name('status');
        Route::get('/logs',          [AdminSubscriptionController::class, 'logsPage'])->name('logs');
        Route::post('/sync-status',  [AdminSubscriptionController::class, 'syncPaytmStatus'])->name('sync-status');
        Route::post('/sync-razorpay', [AdminSubscriptionController::class, 'syncRazorpayStatus'])->name('sync-razorpay');
        Route::get('/{id}',          [AdminSubscriptionController::class, 'show'])->name('show');
        Route::patch('/{id}/activate', [AdminSubscriptionController::class, 'activate'])->name('activate');
        Route::patch('/{id}/cancel', [AdminSubscriptionController::class, 'cancel'])->name('cancel');
        Route::post('/{id}/refund',  [AdminSubscriptionController::class, 'refund'])->name('refund');
        Route::patch('/{id}/extend', [AdminSubscriptionController::class, 'extend'])->name('extend');
        Route::post('/assign',       [AdminSubscriptionController::class, 'assign'])->name('assign');
    });

    // Payment Gateways (Active / Inactive Switcher & Settings)
    Route::prefix('payment-gateways')->name('payment-gateways.')->group(function () {
        Route::get('/',              [\App\Http\Controllers\Admin\AdminPaymentGatewayController::class, 'index'])->name('index');
        Route::post('/toggle',       [\App\Http\Controllers\Admin\AdminPaymentGatewayController::class, 'toggleActive'])->name('toggle');
        Route::post('/update',       [\App\Http\Controllers\Admin\AdminPaymentGatewayController::class, 'updateCredentials'])->name('update');
        Route::post('/test-connection', [\App\Http\Controllers\Admin\AdminPaymentGatewayController::class, 'testConnection'])->name('test-connection');
    });

    // Plans
    Route::prefix('plans')->name('plans.')->group(function () {
        Route::get('/', [AdminPlanController::class, 'index'])->name('index');
        Route::get('/create', [AdminPlanController::class, 'create'])->name('create');
        Route::post('/', [AdminPlanController::class, 'store'])->name('store');
        Route::get('/{plan}/edit', [AdminPlanController::class, 'edit'])->name('edit');
        Route::put('/{plan}', [AdminPlanController::class, 'update'])->name('update');
        Route::delete('/{plan}', [AdminPlanController::class, 'destroy'])->name('destroy');
        Route::post('/{plan}/duplicate', [AdminPlanController::class, 'duplicate'])->name('duplicate');
        Route::patch('/{plan}/toggle', [AdminPlanController::class, 'toggleActive'])->name('toggle');
        Route::patch('/{plan}/toggle-visible', [AdminPlanController::class, 'toggleVisible'])->name('toggle-visible');
        Route::get('/compare', [AdminPlanController::class, 'compare'])->name('compare');
    });

    // Coupons
    Route::prefix('coupons')->name('coupons.')->group(function () {
        Route::get('/', [AdminCouponController::class, 'index'])->name('index');
        Route::get('/create', [AdminCouponController::class, 'create'])->name('create');
        Route::post('/', [AdminCouponController::class, 'store'])->name('store');
        Route::get('/{coupon}/edit', [AdminCouponController::class, 'edit'])->name('edit');
        Route::put('/{coupon}', [AdminCouponController::class, 'update'])->name('update');
        Route::delete('/{coupon}', [AdminCouponController::class, 'destroy'])->name('destroy');
        Route::patch('/{coupon}/toggle', [AdminCouponController::class, 'toggleActive'])->name('toggle');
    });

    // Referrals & 2-Day Free Trial Rewards
    Route::prefix('referrals')->name('referrals.')->group(function () {
        Route::get('/', [AdminReferralController::class, 'index'])->name('index');
        Route::post('/', [AdminReferralController::class, 'store'])->name('store');
        Route::post('/settings', [AdminReferralController::class, 'updateSettings'])->name('settings.update');
        Route::post('/{referral}/approve', [AdminReferralController::class, 'approve'])->name('approve');
        Route::post('/{referral}/reject', [AdminReferralController::class, 'reject'])->name('reject');
    });

    // Reports & Analytics
    Route::prefix('reports')->name('reports.')->group(function () {
        Route::get('/',        [\App\Http\Controllers\Admin\AdminReportController::class, 'index'])->name('index');
        Route::get('/export',  [\App\Http\Controllers\Admin\AdminReportController::class, 'exportCsv'])->name('export');
    });

    // Complaints & Support Helpdesk Center
    Route::prefix('complaints')->name('complaints.')->group(function () {
        Route::get('/',                 [AdminComplaintController::class, 'index'])->name('index');
        Route::get('/reports/{id}',     [AdminComplaintController::class, 'showReport'])->name('reports.show');
        Route::put('/reports/{id}',     [AdminComplaintController::class, 'updateReport'])->name('reports.update');
        Route::get('/tickets/{id}',     [AdminComplaintController::class, 'showTicket'])->name('tickets.show');
        Route::put('/tickets/{id}',     [AdminComplaintController::class, 'updateTicket'])->name('tickets.update');
    });

    // Success Stories
    Route::prefix('stories')->name('stories.')->group(function () {
        Route::get('/',              [AdminStoryController::class, 'index'])->name('index');
        Route::patch('/{id}/publish',[AdminStoryController::class, 'publish'])->name('publish');
        Route::patch('/{id}/feature',[AdminStoryController::class, 'feature'])->name('feature');
        Route::delete('/{id}',       [AdminStoryController::class, 'destroy'])->name('destroy');
    });

    // Roles & Permissions
    Route::resource('roles', RoleController::class)->except(['show']);

    // Master Data
    Route::prefix('master')->name('master.')->group(function () {
        
        // Location Master Data
        Route::patch('countries/{country}/toggle-status', [CountryController::class, 'toggleStatus'])->name('countries.toggle-status');
        Route::resource('countries', CountryController::class)->except(['create', 'show']);

        Route::patch('states/{state}/toggle-status', [StateController::class, 'toggleStatus'])->name('states.toggle-status');
        Route::resource('states', StateController::class)->except(['create', 'show']);

        Route::patch('cities/{city}/toggle-status', [CityController::class, 'toggleStatus'])->name('cities.toggle-status');
        Route::resource('cities', CityController::class)->except(['create', 'show']);

        Route::patch('religions/{religion}/toggle-status', [ReligionController::class, 'toggleStatus'])->name('religions.toggle-status');
        Route::resource('religions', ReligionController::class)->except(['create', 'show']);

        Route::patch('communities/{community}/toggle-status', [CommunityController::class, 'toggleStatus'])->name('communities.toggle-status');
        Route::resource('communities', CommunityController::class)->except(['create', 'show']);

        // Personal Attributes Master Data
        Route::patch('marital-statuses/{marital_status}/toggle-status', [MaritalStatusController::class, 'toggleStatus'])->name('marital-statuses.toggle-status');
        Route::resource('marital-statuses', MaritalStatusController::class)->parameters(['marital-statuses' => 'marital_status'])->except(['create', 'show']);

        Route::patch('heights/{height}/toggle-status', [HeightController::class, 'toggleStatus'])->name('heights.toggle-status');
        Route::resource('heights', HeightController::class)->except(['create', 'show']);

        Route::patch('weights/{weight}/toggle-status', [WeightController::class, 'toggleStatus'])->name('weights.toggle-status');
        Route::resource('weights', WeightController::class)->except(['create', 'show']);

        Route::patch('body-types/{body_type}/toggle-status', [BodyTypeController::class, 'toggleStatus'])->name('body-types.toggle-status');
        Route::resource('body-types', BodyTypeController::class)->parameters(['body-types' => 'body_type'])->except(['create', 'show']);

        Route::patch('skin-tones/{skin_tone}/toggle-status', [SkinToneController::class, 'toggleStatus'])->name('skin-tones.toggle-status');
        Route::resource('skin-tones', SkinToneController::class)->parameters(['skin-tones' => 'skin_tone'])->except(['create', 'show']);

        Route::patch('disabilities/{disability}/toggle-status', [DisabilityController::class, 'toggleStatus'])->name('disabilities.toggle-status');
        Route::resource('disabilities', DisabilityController::class)->except(['create', 'show']);

        Route::patch('manglik-statuses/{manglik_status}/toggle-status', [ManglikStatusController::class, 'toggleStatus'])->name('manglik-statuses.toggle-status');
        Route::resource('manglik-statuses', ManglikStatusController::class)->parameters(['manglik-statuses' => 'manglik_status'])->except(['create', 'show']);

        // Education & Career Master Data
        Route::patch('qualifications/{qualification}/toggle-status', [QualificationController::class, 'toggleStatus'])->name('qualifications.toggle-status');
        Route::resource('qualifications', QualificationController::class)->except(['create', 'show']);

        Route::patch('education-fields/{education_field}/toggle-status', [EducationFieldController::class, 'toggleStatus'])->name('education-fields.toggle-status');
        Route::resource('education-fields', EducationFieldController::class)->parameters(['education-fields' => 'education_field'])->except(['create', 'show']);

        Route::patch('occupations/{occupation}/toggle-status', [OccupationController::class, 'toggleStatus'])->name('occupations.toggle-status');
        Route::resource('occupations', OccupationController::class)->except(['create', 'show']);

        Route::patch('industries/{industry}/toggle-status', [IndustryController::class, 'toggleStatus'])->name('industries.toggle-status');
        Route::resource('industries', IndustryController::class)->parameters(['industries' => 'industry'])->except(['create', 'show']);

        Route::patch('income-ranges/{income_range}/toggle-status', [IncomeRangeController::class, 'toggleStatus'])->name('income-ranges.toggle-status');
        Route::resource('income-ranges', IncomeRangeController::class)->parameters(['income-ranges' => 'income_range'])->except(['create', 'show']);

        Route::patch('employment-types/{employment_type}/toggle-status', [EmploymentTypeController::class, 'toggleStatus'])->name('employment-types.toggle-status');
        Route::resource('employment-types', EmploymentTypeController::class)->parameters(['employment-types' => 'employment_type'])->except(['create', 'show']);

        // Lifestyle & Preferences Master Data
        Route::patch('diet-types/{diet_type}/toggle-status', [DietTypeController::class, 'toggleStatus'])->name('diet-types.toggle-status');
        Route::resource('diet-types', DietTypeController::class)->parameters(['diet-types' => 'diet_type'])->except(['create', 'show']);

        Route::patch('languages/{language}/toggle-status', [LanguageController::class, 'toggleStatus'])->name('languages.toggle-status');
        Route::resource('languages', LanguageController::class)->except(['create', 'show']);

        Route::patch('mother-tongues/{mother_tongue}/toggle-status', [MotherTongueController::class, 'toggleStatus'])->name('mother-tongues.toggle-status');
        Route::resource('mother-tongues', MotherTongueController::class)->parameters(['mother-tongues' => 'mother_tongue'])->except(['create', 'show']);

        Route::patch('hobbies/{hobby}/toggle-status', [HobbyController::class, 'toggleStatus'])->name('hobbies.toggle-status');
        Route::resource('hobbies', HobbyController::class)->except(['create', 'show']);

        // Family & Astrological Master Data
        Route::patch('family-values/{family_value}/toggle-status', [FamilyValueController::class, 'toggleStatus'])->name('family-values.toggle-status');
        Route::resource('family-values', FamilyValueController::class)->parameters(['family-values' => 'family_value'])->except(['create', 'show']);

        Route::patch('family-types/{family_type}/toggle-status', [FamilyTypeController::class, 'toggleStatus'])->name('family-types.toggle-status');
        Route::resource('family-types', FamilyTypeController::class)->parameters(['family-types' => 'family_type'])->except(['create', 'show']);

        Route::patch('family-statuses/{family_status}/toggle-status', [FamilyStatusController::class, 'toggleStatus'])->name('family-statuses.toggle-status');
        Route::resource('family-statuses', FamilyStatusController::class)->parameters(['family-statuses' => 'family_status'])->except(['create', 'show']);

        Route::patch('residential-statuses/{residential_status}/toggle-status', [ResidentialStatusController::class, 'toggleStatus'])->name('residential-statuses.toggle-status');
        Route::resource('residential-statuses', ResidentialStatusController::class)->parameters(['residential-statuses' => 'residential_status'])->except(['create', 'show']);

        Route::patch('citizenships/{citizenship}/toggle-status', [CitizenshipController::class, 'toggleStatus'])->name('citizenships.toggle-status');
        Route::resource('citizenships', CitizenshipController::class)->except(['create', 'show']);
    });
});
