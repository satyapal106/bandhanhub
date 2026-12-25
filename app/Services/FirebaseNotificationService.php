<?php

namespace App\Services;

use App\Models\User;
use App\Models\UserNotification;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class FirebaseNotificationService
{
    /**
     * Cache key for FCM v1 Bearer Token
     */
    protected const CACHE_KEY = 'fcm_v1_bearer_token';

    /**
     * Service Account JSON Path
     */
    protected static function getKeyPath(): string
    {
        return storage_path('app/firebase-key.json');
    }

    /**
     * URL-safe Base64 encode
     */
    protected static function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }

    /**
     * Retrieve or generate Google OAuth2 Access Token for FCM HTTP v1
     */
    public static function getAccessToken(): ?string
    {
        $cachedToken = Cache::get(self::CACHE_KEY);
        if ($cachedToken) {
            return $cachedToken;
        }

        $keyPath = self::getKeyPath();
        if (!file_exists($keyPath)) {
            Log::warning("[FCM] Firebase service key file not found at: {$keyPath}");
            return null;
        }

        try {
            $keyData = json_decode(file_get_contents($keyPath), true);
            if (empty($keyData['client_email']) || empty($keyData['private_key'])) {
                Log::error('[FCM] Invalid firebase-key.json format.');
                return null;
            }

            $now = time();
            $header = self::base64UrlEncode(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
            $claim = self::base64UrlEncode(json_encode([
                'iss'   => $keyData['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud'   => 'https://oauth2.googleapis.com/token',
                'exp'   => $now + 3600,
                'iat'   => $now,
            ]));

            $signature = '';
            $success = openssl_sign("{$header}.{$claim}", $signature, $keyData['private_key'], OPENSSL_ALGO_SHA256);
            if (!$success) {
                Log::error('[FCM] openssl_sign failed while generating Google OAuth2 JWT.');
                return null;
            }

            $jwt = "{$header}.{$claim}." . self::base64UrlEncode($signature);

            $response = Http::withoutVerifying()
                ->asForm()
                ->timeout(10)
                ->post('https://oauth2.googleapis.com/token', [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion'  => $jwt,
                ]);

            if ($response->successful()) {
                $token = $response->json('access_token');
                $expiresIn = (int) ($response->json('expires_in') ?? 3600);
                Cache::put(self::CACHE_KEY, $token, max(60, $expiresIn - 100));
                return $token;
            }

            Log::error('[FCM] Failed to exchange JWT for OAuth2 token: ' . $response->body());
            return null;
        } catch (\Throwable $e) {
            Log::error('[FCM] Exception while retrieving Google OAuth2 token: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Send push notification directly to an FCM device token
     */
    public static function sendToToken(string $fcmToken, string $title, string $body, array $data = [], ?string $imageUrl = null): bool
    {
        $accessToken = self::getAccessToken();
        if (!$accessToken) {
            return false;
        }

        $keyPath = self::getKeyPath();
        $keyData = @json_decode(@file_get_contents($keyPath), true);
        $projectId = $keyData['project_id'] ?? 'bandhanhub-5bec4';

        $url = "https://fcm.googleapis.com/v1/projects/{$projectId}/messages:send";

        $message = [
            'token' => $fcmToken,
            'notification' => [
                'title' => $title,
                'body'  => $body,
            ],
            'android' => [
                'priority' => 'HIGH',
                'notification' => [
                    'channel_id'              => 'bandhanhub_default',
                    'sound'                   => 'default',
                    'default_vibrate_timings' => true,
                    'notification_priority'   => 'PRIORITY_HIGH',
                    'visibility'              => 'PUBLIC',
                    'click_action'            => 'OPEN_APP',
                ],
            ],
        ];

        if ($imageUrl) {
            $message['notification']['image'] = $imageUrl;
            $message['android']['notification']['image'] = $imageUrl;
        }

        // Add custom string data attributes (FCM data requires string values)
        if (!empty($data)) {
            $stringData = [];
            foreach ($data as $k => $v) {
                $stringData[(string) $k] = is_scalar($v) ? (string) $v : json_encode($v);
            }
            $message['data'] = $stringData;
        }

        try {
            $response = Http::withoutVerifying()
                ->withToken($accessToken)
                ->timeout(10)
                ->post($url, ['message' => $message]);

            if ($response->successful()) {
                Log::info("[FCM] Push sent successfully to token: " . substr($fcmToken, 0, 15) . "... Title: {$title}");
                return true;
            }

            $errorBody = $response->body();
            Log::warning("[FCM] Push send error: {$errorBody}");

            // Handle invalid/expired tokens by clearing them
            if (str_contains($errorBody, 'UNREGISTERED') || str_contains($errorBody, 'INVALID_ARGUMENT')) {
                User::where('fcm_token', $fcmToken)->update(['fcm_token' => null]);
            }

            return false;
        } catch (\Throwable $e) {
            Log::error("[FCM] Exception while sending push: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Resolve a valid HTTPS signed profile photo URL for FCM rich notifications.
     */
    protected static function resolvePushPhotoUrl(?User $recipient, ?User $sender): ?string
    {
        if (!$recipient || !$sender) {
            return null;
        }
        try {
            $candidate = app(ProfileVisibilityService::class)->getViewerPhotoUrl($recipient, $sender);
            if (is_string($candidate) && str_starts_with($candidate, 'https://')) {
                return $candidate;
            }
        } catch (\Throwable $e) {
            // Skip broken/private image URL so FCM push still delivers cleanly
        }
        return null;
    }

    /**
     * Send push notification to a specific User ID
     */
    public static function sendToUser(int|string $userId, string $title, string $body, array $data = [], ?string $imageUrl = null): bool
    {
        $user = User::find($userId);
        if (!$user || empty($user->fcm_token)) {
            $type = (string) ($data['type'] ?? '');
            Log::info("[FCM] Skipped push for user {$userId}: missing fcm_token (type={$type})");
            return false;
        }

        $type = (string) ($data['type'] ?? '');
        if (!app(ProfileVisibilityService::class)->canSendPushNotification($user, $type)) {
            Log::info("[FCM] Skipped push for user {$user->id} due to notification_preference=" . ($user->notification_preference ?? 'all') . " type={$type}");
            return false;
        }

        return self::sendToToken($user->fcm_token, $title, $body, $data, $imageUrl);
    }

    /**
     * Send Chat Message Push
     * Never exposes message content/previews to non-subscribed recipients,
     * and prompts non-subscribed users via Firebase push to upgrade and view.
     */
    public static function sendChatMessage(int|string $recipientId, User $sender, string $messageText, ?int $conversationId = null): bool
    {
        $recipient = User::find($recipientId);
        $canViewMessageContent = $recipient && $recipient->hasActiveSubscription();

        $senderName = trim((string) ($sender->name ?: 'BandhanHub Match'));
        $title = $canViewMessageContent
            ? $senderName
            : "💬 New Message from {$senderName}";
        $body = $canViewMessageContent
            ? mb_strimwidth($messageText, 0, 100, '...')
            : "🔒 Upgrade your subscription to read {$senderName}'s message & reply instantly!";
        $photoUrl = self::resolvePushPhotoUrl($recipient, $sender);

        return self::sendToUser(
            $recipientId,
            $title,
            $body,
            [
                'type'            => 'new_message',
                'conversation_id' => $conversationId ? (string) $conversationId : '',
                'sender_id'       => (string) $sender->id,
                'sender_name'     => $senderName,
                'is_locked'       => $canViewMessageContent ? 'false' : 'true',
                'screen'          => $canViewMessageContent ? 'ChatScreen' : 'SubscriptionScreen',
            ],
            $photoUrl
        );
    }

    /**
     * Send Profile View Push
     */
    public static function sendProfileView(int|string $viewedUserId, User $viewer): bool
    {
        $recipient = User::find($viewedUserId);
        $title = 'Bandhanhub';
        $body = "👀 " . ($viewer->name ?: 'Someone') . " viewed your profile!";
        $photoUrl = self::resolvePushPhotoUrl($recipient, $viewer);

        return self::sendToUser(
            $viewedUserId,
            $title,
            $body,
            [
                'type'      => 'profile_view',
                'viewer_id' => $viewer->id,
                'screen'    => 'NotificationsScreen',
            ],
            $photoUrl
        );
    }

    /**
     * Send New Interest Push
     */
    public static function sendInterestReceived(int|string $targetUserId, User $sender): bool
    {
        $recipient = User::find($targetUserId);
        $title = 'Bandhanhub - New Interest 💖';
        $body = ($sender->name ?: 'A member') . " is interested in your profile!";
        $photoUrl = self::resolvePushPhotoUrl($recipient, $sender);

        return self::sendToUser(
            $targetUserId,
            $title,
            $body,
            [
                'type'      => 'interest_received',
                'sender_id' => $sender->id,
                'screen'    => 'InboxScreen',
            ],
            $photoUrl
        );
    }

    /**
     * Send Interest Accepted Push
     */
    public static function sendInterestAccepted(int|string $targetUserId, User $acceptor): bool
    {
        $recipient = User::find($targetUserId);
        $title = 'Bandhanhub - Request Accepted 🎉';
        $body = ($acceptor->name ?: 'Match') . " accepted your interest request! You can chat now.";
        $photoUrl = self::resolvePushPhotoUrl($recipient, $acceptor);

        return self::sendToUser(
            $targetUserId,
            $title,
            $body,
            [
                'type'       => 'interest_accepted',
                'partner_id' => $acceptor->id,
                'screen'     => 'ChatScreen',
            ],
            $photoUrl
        );
    }

    /**
     * Run a notification broadcast callback safely after DB commit and HTTP response.
     */
    public static function dispatchAfterResponse(callable $callback, string $context = 'Broadcast'): void
    {
        if (app()->runningUnitTests()) {
            return;
        }

        DB::afterCommit(function () use ($callback, $context) {
            dispatch(function () use ($callback, $context) {
                try {
                    $callback();
                } catch (\Throwable $e) {
                    Log::warning("[{$context}] Notification dispatch failed: " . $e->getMessage());
                }
            })->afterResponse();
        });
    }

    /**
     * Broadcast in-app + FCM push notifications to a filtered User query in chunks (never sends email).
     */
    public static function broadcastToUsers(
        Builder $query,
        string $type,
        string $title,
        string $message,
        ?int $fromUserId = null,
        ?string $link = null,
        array $pushData = [],
        ?string $imageUrl = null
    ): int {
        $visibilityService = app(ProfileVisibilityService::class);
        $notifiedCount = 0;

        (clone $query)
            ->select(['id', 'fcm_token', 'notification_preference'])
            ->chunkById(200, function ($recipients) use (
                $type,
                $title,
                $message,
                $fromUserId,
                $link,
                $pushData,
                $imageUrl,
                $visibilityService,
                &$notifiedCount
            ) {
                $now = now();
                $rows = [];
                $pushTokens = [];

                foreach ($recipients as $recipient) {
                    if ($recipient->notification_preference === 'mute') {
                        continue;
                    }

                    $rows[] = [
                        'user_id'      => $recipient->id,
                        'from_user_id' => $fromUserId,
                        'type'         => $type,
                        'title'        => $title,
                        'message'      => $message,
                        'link'         => $link,
                        'created_at'   => $now,
                        'updated_at'   => $now,
                    ];

                    if (!empty($recipient->fcm_token) && $visibilityService->canSendPushNotification($recipient, $type)) {
                        $pushTokens[] = $recipient->fcm_token;
                    }
                }

                if (!empty($rows)) {
                    UserNotification::insert($rows);
                    $notifiedCount += count($rows);
                }

                foreach ($pushTokens as $fcmToken) {
                    self::sendToToken($fcmToken, $title, $message, $pushData, $imageUrl);
                }
            });

        return $notifiedCount;
    }
}
