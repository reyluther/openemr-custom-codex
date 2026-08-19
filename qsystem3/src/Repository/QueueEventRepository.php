<?php

declare(strict_types=1);

namespace QSystem3\Repository;

use QSystem3\Contracts\DatabaseAdapterInterface;
use QSystem3\Domain\StorageException;

final class QueueEventRepository
{
    public function __construct(private readonly DatabaseAdapterInterface $database)
    {
    }

    public function append(
        int $queueEntryId,
        ?string $fromState,
        string $toState,
        string $eventType,
        string $actorType,
        ?int $actorUserId = null,
        ?string $reason = null,
        ?array $metadata = null,
    ): int {
        $encodedMetadata = $metadata === null ? null : json_encode($metadata, JSON_THROW_ON_ERROR);
        try {
            $this->database->execute(
                'INSERT INTO qsystem3_queue_events
                 (queue_entry_id, from_state, to_state, event_type, actor_type, actor_user_id, reason, metadata, occurred_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(6))',
                [$queueEntryId, $fromState, $toState, $eventType, $actorType, $actorUserId, $reason, $encodedMetadata]
            );
        } catch (\Throwable $exception) {
            if ($exception instanceof StorageException) {
                throw $exception;
            }
            throw StorageException::from($exception);
        }

        return $this->database->lastInsertId();
    }

    /** @return list<array<string, mixed>> */
    public function forQueueEntry(int $queueEntryId): array
    {
        return $this->database->fetchAll(
            'SELECT * FROM qsystem3_queue_events WHERE queue_entry_id = ? ORDER BY id ASC',
            [$queueEntryId]
        );
    }
}
