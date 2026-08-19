<?php

declare(strict_types=1);

namespace QSystem3\Security;

final class Escaper
{
    public static function html(mixed $value): string
    {
        return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function attribute(mixed $value): string
    {
        return self::html($value);
    }
}
