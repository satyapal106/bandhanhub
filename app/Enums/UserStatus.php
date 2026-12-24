<?php

namespace App\Enums;

enum UserStatus: string
{
    case ACTIVE = 'active';
    case INCOMPLETE = 'incomplete';
    case PENDING_VERIFICATION = 'pending_verification';
    case DEACTIVATED = 'deactivated';
    case DELETION_PENDING = 'deletion_pending';
    case DELETED = 'deleted';
    case SUSPENDED = 'suspended';
    case BLOCKED = 'blocked';
    case REJECTED = 'rejected';

    public function label(): string
    {
        return match ($this) {
            self::ACTIVE               => 'Active',
            self::INCOMPLETE           => 'Incomplete Registration',
            self::PENDING_VERIFICATION => 'Pending Verification',
            self::DEACTIVATED          => 'Temporarily Deactivated',
            self::DELETION_PENDING     => 'Deletion Pending',
            self::DELETED              => 'Permanently Deleted',
            self::SUSPENDED            => 'Suspended',
            self::BLOCKED              => 'Banned',
            self::REJECTED             => 'Rejected',
        };
    }

    public function isOperable(): bool
    {
        return $this === self::ACTIVE;
    }

    public function isModerationRestricted(): bool
    {
        return in_array($this, [self::SUSPENDED, self::BLOCKED], true);
    }
}
