<?php

declare(strict_types=1);

namespace QSystem3\Security;

use InvalidArgumentException;

final class Input
{
    public static function positiveInt(array $input, string $key): int
    {
        $value = filter_var($input[$key] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($value === false) {
            throw new InvalidArgumentException('Invalid ' . $key . '.');
        }

        return (int)$value;
    }

    public static function enum(array $input, string $key, array $allowed): string
    {
        $value = trim((string)($input[$key] ?? ''));
        if (!in_array($value, $allowed, true)) {
            throw new InvalidArgumentException('Invalid ' . $key . '.');
        }

        return $value;
    }

    public static function text(array $input, string $key, int $maxLength = 255): string
    {
        $value = trim((string)($input[$key] ?? ''));
        if ($value === '' || mb_strlen($value) > $maxLength) {
            throw new InvalidArgumentException('Invalid ' . $key . '.');
        }

        return $value;
    }
}
