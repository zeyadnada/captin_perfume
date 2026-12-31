<?php

namespace App\Enums;

enum Role: string
{
    case SuperAdmin = 'super_admin';
    case Admin = 'admin';

    /**
     * Seeded roles whose names cannot be changed or deleted.
     *
     * @return list<string>
     */
    public static function systemNames(): array
    {
        return [self::SuperAdmin->value, self::Admin->value];
    }

    public static function isSystem(?string $name): bool
    {
        return in_array($name, self::systemNames(), true);
    }
}
