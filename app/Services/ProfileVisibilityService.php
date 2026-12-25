<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\Request;

class ProfileVisibilityService
{
    /**
     * Check reciprocal block status between viewer and target.
     */
    private function isBlocked(?User $viewer, User $target): bool
    {
        if (!$viewer) {
            return false;
        }
        return $viewer->hasBlockedUser($target->id) || $target->hasBlockedUser($viewer->id);
    }

    /**
     * Check if viewer can view contact details (phone, email) of target user.
     */
    public function canViewContactDetails(?User $viewer, User $target): bool
    {
        if (!$viewer) {
            return false;
        }

        if ($viewer->id === $target->id || $viewer->isAdmin()) {
            return true;
        }

        if ($this->isBlocked($viewer, $target)) {
            return false;
        }

        $visibility = $target->contact_visibility ?? 'accepted_interest';

        return match ($visibility) {
            'private'           => false,
            'public'            => true,
            'premium'           => $viewer->hasActiveSubscription(),
            'accepted_interest' => $viewer->hasMutualAcceptanceWith($target->id) && $viewer->hasActiveSubscription(),
            default             => $viewer->hasMutualAcceptanceWith($target->id) && $viewer->hasActiveSubscription(),
        };
    }

    /**
     * Return contact visibility breakdown respecting phone_only / email_only / both.
     */
    public function getVisibleContactFields(?User $viewer, User $target): array
    {
        $canView = $this->canViewContactDetails($viewer, $target);
        $detailsPref = $target->contact_details_visibility ?? 'both';
        $isSelfOrAdmin = $viewer && ($viewer->id === $target->id || $viewer->isAdmin());

        if (!$canView) {
            return [
                'can_view'                   => false,
                'phone'                      => null,
                'email'                      => null,
                'contact_visibility'         => $target->contact_visibility ?? 'accepted_interest',
                'contact_details_visibility' => $detailsPref,
            ];
        }

        $showPhone = $isSelfOrAdmin || in_array($detailsPref, ['both', 'phone_only'], true);
        $showEmail = $isSelfOrAdmin || in_array($detailsPref, ['both', 'email_only'], true);

        return [
            'can_view'                   => true,
            'phone'                      => $showPhone ? $target->phone : null,
            'email'                      => $showEmail ? $target->email : null,
            'contact_visibility'         => $target->contact_visibility ?? 'accepted_interest',
            'contact_details_visibility' => $detailsPref,
        ];
    }

    /**
     * Check if viewer can view unblurred photos of target user.
     */
    public function canViewPhotos(?User $viewer, User $target): bool
    {
        if ($viewer && ($viewer->id === $target->id || $viewer->isAdmin())) {
            return true;
        }

        if ($this->isBlocked($viewer, $target)) {
            return false;
        }

        $visibility = $target->photo_visibility ?? 'public';

        return match ($visibility) {
            'public'            => true,
            'members'           => (bool) $viewer,
            'accepted_interest' => $viewer ? $viewer->hasMutualAcceptanceWith($target->id) : false,
            'premium'           => $viewer ? $viewer->hasActiveSubscription() : false,
            'private'           => $viewer ? $viewer->hasMutualAcceptanceWith($target->id) : false,
            default             => true,
        };
    }

    /**
     * Return structured photo access flags for API serialization.
     */
    public function getPhotoAccess(?User $viewer, User $target): array
    {
        $visibility = $target->photo_visibility ?? 'public';
        $canView = $this->canViewPhotos($viewer, $target);
        $isBlocked = $this->isBlocked($viewer, $target);

        return [
            'can_view_photo'   => $canView,
            'is_photo_blurred' => !$canView && !$isBlocked && $visibility === 'private',
            'is_photo_hidden'  => !$canView && ($isBlocked || $visibility !== 'private'),
            'photo_visibility' => $visibility,
        ];
    }

    /**
     * Generate viewer-signed photo URL when the photo points to an internal streaming route.
     */
    public function getViewerPhotoUrl(?User $viewer, User $target, ?string $rawUrl = null): ?string
    {
        $access = $this->getPhotoAccess($viewer, $target);
        if ($access['is_photo_hidden']) {
            return null;
        }

        $url = $rawUrl ?? $target->photo_url;
        if (!$url || !$viewer) {
            return $url;
        }

        return $this->signStreamUrl($url, $viewer, $target);
    }

    private function appendSignedViewerParams(string $url, int $viewerId, string $contextPrefix, int $resourceId): string
    {
        // Quantize expiry to a 12-hour bucket so the signed URL stays stable across polling calls
        $bucket = 43200;
        $exp = ((int) floor(time() / $bucket) + 2) * $bucket;
        $sig = hash_hmac('sha256', "{$contextPrefix}:{$viewerId}:{$resourceId}:{$exp}", (string) config('app.key'));
        $separator = str_contains($url, '?') ? '&' : '?';

        return $url . $separator . http_build_query([
            'v'   => $viewerId,
            'exp' => $exp,
            'sig' => $sig,
        ]);
    }

    private function resolveSignedOrSanctumViewer(Request $request, string $contextPrefix, int $resourceId): ?User
    {
        $viewer = $request->user() ?? auth('sanctum')->user();
        if ($viewer instanceof User) {
            return $viewer;
        }

        $viewerId = $request->query('v');
        $exp = $request->query('exp');
        $sig = $request->query('sig');

        if ($viewerId && $exp && $sig && ctype_digit((string) $viewerId) && ctype_digit((string) $exp)) {
            if ((int) $exp >= time()) {
                $expected = hash_hmac('sha256', "{$contextPrefix}:{$viewerId}:{$resourceId}:{$exp}", (string) config('app.key'));
                if (hash_equals($expected, (string) $sig)) {
                    return User::find((int) $viewerId);
                }
            }
        }

        return null;
    }

    /**
     * Append signed viewer query parameters to internal photo stream URLs so mobile <Image> tags authenticate cleanly.
     */
    public function signStreamUrl(string $url, User $viewer, User $target): string
    {
        if (!str_contains($url, '/profile-photo') && !str_contains($url, '/stream')) {
            return $url;
        }

        if (!str_contains($url, 'pv=')) {
            $sep = str_contains($url, '?') ? '&' : '?';
            $url .= $sep . 'pv=' . $target->photoVersionToken();
        }

        return $this->appendSignedViewerParams($url, $viewer->id, 'photo', $target->id);
    }

    /**
     * Resolve viewer from either Sanctum Bearer auth or valid HMAC signature query parameters.
     */
    public function resolveViewerFromStreamRequest(Request $request, User $target): ?User
    {
        return $this->resolveSignedOrSanctumViewer($request, 'photo', $target->id);
    }

    /**
     * Append signed viewer query parameters to chat attachment stream URLs so mobile <Image> tags authenticate cleanly.
     */
    public function signChatAttachmentUrl(string $url, int $viewerId, int $messageId): string
    {
        if (!str_contains($url, '/chat/attachment/') && !str_contains($url, '/attachment')) {
            return $url;
        }

        return $this->appendSignedViewerParams($url, $viewerId, 'chat_att', $messageId);
    }

    /**
     * Resolve viewer for chat attachment stream from either Sanctum Bearer auth or valid HMAC signature.
     */
    public function resolveViewerFromChatAttachmentRequest(Request $request, int $messageId): ?User
    {
        return $this->resolveSignedOrSanctumViewer($request, 'chat_att', $messageId);
    }

    /**
     * Generate a blurred JPEG binary string for 'Blurred on Request' photos using PHP GD when available.
     */
    public function generateBlurredPhotoBytes(string $filePath): ?string
    {
        if (!function_exists('imagecreatefromstring') || !file_exists($filePath)) {
            return null;
        }

        $raw = @file_get_contents($filePath);
        if (!$raw) {
            return null;
        }

        $src = @imagecreatefromstring($raw);
        if (!$src) {
            return null;
        }

        $w = imagesx($src);
        $h = imagesy($src);
        if ($w <= 0 || $h <= 0) {
            imagedestroy($src);
            return null;
        }

        // Downscale aggressively then upscale back to achieve a strong privacy blur reliably across all GD builds
        $tinyW = max(16, (int) round($w / 20));
        $tinyH = max(16, (int) round($h / 20));
        $tiny = imagecreatetruecolor($tinyW, $tinyH);
        imagecopyresampled($tiny, $src, 0, 0, 0, 0, $tinyW, $tinyH, $w, $h);
        if (function_exists('imagefilter')) {
            for ($i = 0; $i < 6; $i++) {
                @imagefilter($tiny, IMG_FILTER_GAUSSIAN_BLUR);
            }
        }

        $out = imagecreatetruecolor($w, $h);
        imagecopyresampled($out, $tiny, 0, 0, 0, 0, $w, $h, $tinyW, $tinyH);
        if (function_exists('imagefilter')) {
            for ($i = 0; $i < 4; $i++) {
                @imagefilter($out, IMG_FILTER_GAUSSIAN_BLUR);
            }
        }

        ob_start();
        imagejpeg($out, null, 70);
        $bytes = ob_get_clean();

        imagedestroy($src);
        imagedestroy($tiny);
        imagedestroy($out);

        return $bytes ?: null;
    }

    /**
     * Check DOB & Age visibility rules.
     */
    public function getDobAccess(?User $viewer, User $target): array
    {
        $pref = $target->dob_visibility ?? 'age_only';
        if ($viewer && ($viewer->id === $target->id || $viewer->isAdmin())) {
            return ['show_age' => true, 'show_dob' => true, 'dob_visibility' => $pref];
        }

        return match ($pref) {
            'full'     => ['show_age' => true, 'show_dob' => true, 'dob_visibility' => 'full'],
            'hidden'   => ['show_age' => false, 'show_dob' => false, 'dob_visibility' => 'hidden'],
            'age_only' => ['show_age' => true, 'show_dob' => false, 'dob_visibility' => 'age_only'],
            default    => ['show_age' => true, 'show_dob' => false, 'dob_visibility' => 'age_only'],
        };
    }

    /**
     * Check Annual Income visibility rules.
     */
    public function canViewIncome(?User $viewer, User $target): bool
    {
        if ($viewer && ($viewer->id === $target->id || $viewer->isAdmin())) {
            return true;
        }

        if ($this->isBlocked($viewer, $target)) {
            return false;
        }

        $pref = $target->income_visibility ?? 'public';

        return match ($pref) {
            'private' => false,
            'premium' => $viewer ? $viewer->hasActiveSubscription() : false,
            'public'  => true,
            default   => true,
        };
    }

    /**
     * Evaluate whether $sender can message $target based on target's message_privacy + subscription.
     */
    public function canMessageTarget(User $sender, User $target): array
    {
        if ($sender->id === $target->id) {
            return [
                'allowed' => false,
                'status'  => 400,
                'code'    => 'SELF_MESSAGE',
                'message' => 'You cannot start a conversation with yourself.',
            ];
        }

        if ($sender->hasBlockedUser($target->id) || $target->hasBlockedUser($sender->id)) {
            return [
                'allowed' => false,
                'status'  => 403,
                'code'    => 'BLOCKED',
                'message' => 'Communication is blocked between these users.',
            ];
        }

        if (!$sender->hasActiveSubscription()) {
            return [
                'allowed'               => false,
                'status'                => 403,
                'requires_subscription' => true,
                'code'                  => 'SUBSCRIPTION_REQUIRED',
                'message'               => 'An active subscription plan is required to send or view messages.',
            ];
        }

        $pref = $target->message_privacy ?? 'accepted_interest';

        if ($pref === 'all_matches') {
            return ['allowed' => true, 'message_privacy' => $pref];
        }

        if ($pref === 'verified_only') {
            if ($sender->is_verified_profile || $sender->hasMutualAcceptanceWith($target->id)) {
                return ['allowed' => true, 'message_privacy' => $pref];
            }

            return [
                'allowed'                   => false,
                'status'                    => 403,
                'requires_verified_profile' => true,
                'code'                      => 'VERIFIED_PROFILE_REQUIRED',
                'message'                   => 'This member only allows messages from verified profiles.',
                'message_privacy'           => $pref,
            ];
        }

        if (!$sender->hasMutualAcceptanceWith($target->id)) {
            return [
                'allowed'                    => false,
                'status'                     => 403,
                'requires_mutual_acceptance' => true,
                'code'                       => 'MUTUAL_ACCEPTANCE_REQUIRED',
                'message'                    => 'Both users must accept each other\'s requests before chatting is unlocked.',
                'message_privacy'            => $pref,
            ];
        }

        return ['allowed' => true, 'message_privacy' => $pref];
    }

    /**
     * Check whether push notification of $type should be delivered to $target.
     */
    public function canSendPushNotification(User $target, string $type = ''): bool
    {
        $pref = $target->notification_preference ?? 'all';
        if ($pref === 'mute') {
            return false;
        }
        if ($pref === 'messages_only') {
            return in_array($type, ['new_message', 'chat_message', 'message'], true);
        }
        return true;
    }

    /**
     * Mask sensitive profile fields (age, dob, annual_income) according to target's privacy settings.
     */
    public function maskProfileFields(?User $viewer, User $target, ?array $profileArr): ?array
    {
        if (!$profileArr) {
            return null;
        }

        $dobAccess = $this->getDobAccess($viewer, $target);
        $canIncome = $this->canViewIncome($viewer, $target);

        if (!$dobAccess['show_age']) {
            $profileArr['age'] = null;
        }
        if (!$dobAccess['show_dob']) {
            $profileArr['date_of_birth'] = null;
        }
        if (!$canIncome) {
            $profileArr['annual_income'] = null;
        }

        return $profileArr;
    }

    /**
     * Convenience privacy metadata block to attach to user/card payloads.
     */
    public function getPrivacyFlagsForViewer(?User $viewer, User $target): array
    {
        $photoAccess = $this->getPhotoAccess($viewer, $target);
        $dobAccess = $this->getDobAccess($viewer, $target);
        $canIncome = $this->canViewIncome($viewer, $target);
        $canContact = $this->canViewContactDetails($viewer, $target);

        return [
            'can_view_photo'             => $photoAccess['can_view_photo'],
            'is_photo_blurred'           => $photoAccess['is_photo_blurred'],
            'is_photo_hidden'            => $photoAccess['is_photo_hidden'],
            'photo_visibility'           => $photoAccess['photo_visibility'],
            'show_age'                   => $dobAccess['show_age'],
            'show_dob'                   => $dobAccess['show_dob'],
            'dob_visibility'             => $dobAccess['dob_visibility'],
            'can_view_income'            => $canIncome,
            'income_visibility'          => $target->income_visibility ?? 'public',
            'can_view_contact'           => $canContact,
            'contact_visibility'         => $target->contact_visibility ?? 'accepted_interest',
            'contact_details_visibility' => $target->contact_details_visibility ?? 'both',
            'message_privacy'            => $target->message_privacy ?? 'accepted_interest',
        ];
    }

    /**
     * Check if viewer can view horoscope details of target user.
     */
    public function canViewHoroscope(?User $viewer, User $target): bool
    {
        if ($viewer && ($viewer->id === $target->id || $viewer->isAdmin())) {
            return true;
        }

        if ($this->isBlocked($viewer, $target)) {
            return false;
        }

        if (!$viewer || !$viewer->hasMutualAcceptanceWith($target->id)) {
            return false;
        }

        $visibility = $target->horoscope_visibility ?? 'public';

        return match ($visibility) {
            'public'            => true,
            'members'           => (bool) $viewer,
            'accepted_interest' => $viewer->hasMutualAcceptanceWith($target->id),
            'premium'           => $viewer->hasActiveSubscription(),
            'private'           => false,
            default             => true,
        };
    }

    /**
     * Check if viewer can view family details of target user.
     */
    public function canViewFamilyDetails(?User $viewer, User $target): bool
    {
        if ($viewer && ($viewer->id === $target->id || $viewer->isAdmin())) {
            return true;
        }

        if ($this->isBlocked($viewer, $target)) {
            return false;
        }

        if (!$viewer || !$viewer->hasMutualAcceptanceWith($target->id)) {
            return false;
        }

        $visibility = $target->family_visibility ?? 'public';

        return match ($visibility) {
            'public'            => true,
            'members'           => (bool) $viewer,
            'accepted_interest' => $viewer->hasMutualAcceptanceWith($target->id),
            'premium'           => $viewer->hasActiveSubscription(),
            'private'           => false,
            default             => true,
        };
    }
}
