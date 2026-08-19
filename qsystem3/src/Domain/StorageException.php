<?php

declare(strict_types=1);

namespace QSystem3\Domain;

use RuntimeException;

final class StorageException extends RuntimeException
{
    public static function from(\Throwable $previous): self
    {
        return new self('qsystem3 storage operation failed.', 0, $previous);
    }
}
