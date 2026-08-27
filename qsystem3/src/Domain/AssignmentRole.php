<?php

declare(strict_types=1);

namespace QSystem3\Domain;

final class AssignmentRole
{
    public const SECRETARY = 'secretary';
    public const PROVIDER = 'provider';
    public const ASC_NURSE = 'asc_nurse';
    public const ADMINISTRATOR = 'administrator';

    public static function all(): array
    {
        return [self::SECRETARY, self::PROVIDER, self::ASC_NURSE, self::ADMINISTRATOR];
    }

    public static function requireValid(string $role): string
    {
        if (!in_array($role, self::all(), true)) {
            throw new \InvalidArgumentException('Invalid assignment role.');
        }
        return $role;
    }
}
