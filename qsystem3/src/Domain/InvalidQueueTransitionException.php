<?php

declare(strict_types=1);

namespace QSystem3\Domain;

use RuntimeException;

final class InvalidQueueTransitionException extends RuntimeException
{
    public function __construct(string $from, string $to)
    {
        parent::__construct('The requested queue action is not valid for the current state.');
    }
}
