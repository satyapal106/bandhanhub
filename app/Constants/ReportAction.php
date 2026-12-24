<?php

namespace App\Constants;

class ReportAction
{
    public const NONE = 'none';
    public const WARN = 'warn';
    public const SUSPEND = 'suspend';
    public const MARK_FAKE = 'mark_fake';
    public const REMOVE_PHOTO = 'remove_photo';

    public static function all(): array
    {
        return [
            self::NONE,
            self::WARN,
            self::SUSPEND,
            self::MARK_FAKE,
            self::REMOVE_PHOTO,
        ];
    }

    public static function labels(): array
    {
        return [
            self::NONE => 'No Action (Reply Only)',
            self::WARN => 'Warn User (Send Warning Notification)',
            self::SUSPEND => 'Suspend User Account',
            self::MARK_FAKE => 'Mark Profile as Fake',
            self::REMOVE_PHOTO => 'Remove Profile Photo',
        ];
    }
}
