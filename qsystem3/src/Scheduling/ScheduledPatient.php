<?php

declare(strict_types=1);

namespace QSystem3\Scheduling;

final class ScheduledPatient
{
    public function __construct(
        public readonly int $queueId,
        public readonly string $priorityClass,
        public readonly string $enqueuedAt,
        public readonly string $currentState,
        public readonly int $version,
    ) {
    }
}
