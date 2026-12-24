<?php

namespace App\Services\Account;

use App\Models\RestrictedIdentifier;
use App\Models\User;

class ModerationRestrictionService
{
    public function hashPhone(?string $rawPhone): ?string
    {
        $clean = User::normalizePhoneValue($rawPhone);
        if (strlen($clean) !== 10) {
            return null;
        }

        return hash_hmac('sha256', 'restricted_phone|' . $clean, (string) config('app.key'));
    }

    public function isPhoneBanned(?string $rawPhone): bool
    {
        $hash = $this->hashPhone($rawPhone);
        if (!$hash) {
            return false;
        }

        return RestrictedIdentifier::active()
            ->where('identifier_hash', $hash)
            ->where('restriction_type', 'banned')
            ->exists();
    }

    public function recordBanRestriction(
        User $user,
        ?User $actor = null,
        ?string $reason = null,
        ?string $plainPhone = null
    ): ?RestrictedIdentifier {
        $phone = $plainPhone ?: ($user->active_phone ?: $user->phone);
        $hash = $this->hashPhone($phone);
        if (!$hash) {
            return null;
        }

        $existing = RestrictedIdentifier::active()
            ->where('identifier_hash', $hash)
            ->where('restriction_type', 'banned')
            ->first();

        if ($existing) {
            return $existing;
        }

        return RestrictedIdentifier::create([
            'identifier_hash'  => $hash,
            'identifier_type'  => 'phone',
            'restriction_type' => 'banned',
            'reason'           => $reason ?: 'Administrative ban restriction',
            'source_user_id'   => $user->id,
            'restricted_by'    => $actor?->id,
            'restricted_at'    => now(),
        ]);
    }

    public function liftBanRestriction(int $restrictionId, ?User $actor = null, ?string $notes = null): bool
    {
        $record = RestrictedIdentifier::active()->find($restrictionId);
        if (!$record) {
            return false;
        }

        $record->update([
            'lifted_at'    => now(),
            'lifted_by'    => $actor?->id,
            'review_notes' => $notes ?: 'Reviewed and lifted by administrator',
        ]);

        return true;
    }

    public function liftBanForPhone(string $rawPhone, ?User $actor = null, ?string $notes = null): int
    {
        $hash = $this->hashPhone($rawPhone);
        if (!$hash) {
            return 0;
        }

        return RestrictedIdentifier::active()
            ->where('identifier_hash', $hash)
            ->where('restriction_type', 'banned')
            ->update([
                'lifted_at'    => now(),
                'lifted_by'    => $actor?->id,
                'review_notes' => $notes ?: 'Unbanned by administrator',
            ]);
    }
}
