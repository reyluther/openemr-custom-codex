<?php

declare(strict_types=1);

namespace QSystem3\Scheduling;

final class SchedulerState
{
    public function __construct(public readonly int $cursor = 0)
    {
    }
}
