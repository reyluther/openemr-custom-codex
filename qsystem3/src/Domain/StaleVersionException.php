<?php

declare(strict_types=1);

namespace QSystem3\Domain;

use RuntimeException;

final class StaleVersionException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('The queue entry was changed by another action. Refresh and try again.');
    }
}
