<?php

namespace App\Enums;

enum PreferencePriority: string
{
    case MUST_HAVE     = 'must_have';
    case PREFERRED     = 'preferred';
    case DOESNT_MATTER = 'doesnt_matter';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
