<?php

declare(strict_types=1);

namespace QSystem3\Support;

final class Autoloader
{
    public static function register(string $sourceDirectory): void
    {
        spl_autoload_register(static function (string $class) use ($sourceDirectory): void {
            $prefix = 'QSystem3\\';
            if (!str_starts_with($class, $prefix)) {
                return;
            }

            $relative = str_replace('\\', DIRECTORY_SEPARATOR, substr($class, strlen($prefix)));
            $file = rtrim($sourceDirectory, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . $relative . '.php';
            if (is_file($file)) {
                require_once $file;
            }
        });
    }
}
