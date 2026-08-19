<?php

declare(strict_types=1);

namespace QSystem3\Repository;

use QSystem3\Contracts\DatabaseAdapterInterface;

final class AscItemRepository
{
    public function __construct(private readonly DatabaseAdapterInterface $database)
    {
    }

    public function createInTransaction(int $queueEntryId, string $procedureName, ?string $notes = null): int
    {
        $this->database->execute(
            'INSERT INTO qsystem3_asc_items
             (queue_entry_id, procedure_name, notes, state, created_at, updated_at)
             VALUES (?, ?, ?, ?, NOW(6), NOW(6))',
            [$queueEntryId, $procedureName, $notes, 'pending']
        );
        return $this->database->lastInsertId();
    }

    /** @return array<string, mixed>|null */
    public function forQueueEntry(int $queueEntryId): ?array
    {
        return $this->database->fetchOne(
            'SELECT * FROM qsystem3_asc_items WHERE queue_entry_id = ?',
            [$queueEntryId]
        );
    }

    public function updateState(int $ascItemId, string $state): void
    {
        $this->database->execute(
            'UPDATE qsystem3_asc_items SET state = ?, updated_at = NOW(6) WHERE id = ?',
            [$state, $ascItemId]
        );
    }
}
