<?php

namespace App\Constants;

class TicketStatus
{
    public const OPEN = 'open';
    public const IN_PROGRESS = 'in_progress';
    public const RESOLVED = 'resolved';
    public const CLOSED = 'closed';

    public static function all(): array
    {
        return [
            self::OPEN,
            self::IN_PROGRESS,
            self::RESOLVED,
            self::CLOSED,
        ];
    }

    public static function labels(): array
    {
        return [
            self::OPEN => 'Open',
            self::IN_PROGRESS => 'In Progress',
            self::RESOLVED => 'Resolved',
            self::CLOSED => 'Closed',
        ];
    }

    public static function validTransitions(string $currentStatus): array
    {
        switch ($currentStatus) {
            case self::OPEN:
                return [self::IN_PROGRESS, self::RESOLVED];
            case self::IN_PROGRESS:
                return [self::RESOLVED, self::CLOSED];
            case self::RESOLVED:
                return [self::CLOSED, self::IN_PROGRESS]; // In case user reopens or needs more work
            case self::CLOSED:
                return [self::OPEN]; // Reopen flow
            default:
                return self::all();
        }
    }
}
