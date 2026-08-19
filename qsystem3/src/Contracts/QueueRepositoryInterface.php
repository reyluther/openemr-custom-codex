<?php

declare(strict_types=1);

namespace QSystem3\Contracts;

interface QueueRepositoryInterface
{
    /**
     * Implementations must execute the state update and event insert in one transaction.
     * The expected version must be checked while the row is locked or atomically updated.
     */
    public function transition(int $queueId, string $fromState, string $toState, int $expectedVersion, int $actorUserId, string $actorType, ?string $reason = null): void;

    /**
     * Implementations must reject an existing active patient/provider/location identity
     * using the database unique constraint and a transaction.
     */
    public function createActiveEntry(array $entry): int;

    /**
     * Return active entries for the patient outside the requested queue entry.
     * The service uses this for a warning; it does not replace the
     * provider/location duplicate constraint.
     *
     * @return list<array<string, mixed>>
     */
    public function findOtherActiveEntries(int $patientPid, ?int $excludeQueueId = null): array;
}
