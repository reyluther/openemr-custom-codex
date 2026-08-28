<?php

declare(strict_types=1);

namespace QSystem3\Repository;

use QSystem3\Contracts\DatabaseAdapterInterface;

final class AscQueueRepository
{
    public function __construct(private readonly DatabaseAdapterInterface $database)
    {
    }

    public function pending(int $locationId): array
    {
        return $this->database->fetchAll(
            "SELECT a.id AS asc_item_id, a.procedure_name, a.notes, a.state AS asc_state,
                    a.created_at AS transferred_at, q.id AS queue_id, q.patient_pid, q.display_name_snapshot,
                    q.version AS queue_version, u.fname AS provider_fname, u.lname AS provider_lname
             FROM qsystem3_asc_items a
             JOIN qsystem3_queue_entries q ON q.id = a.queue_entry_id
             LEFT JOIN users u ON u.id = q.provider_id
             WHERE q.location_id = ? AND q.state = 'sent_to_asc' AND a.state = 'pending'
             ORDER BY a.created_at, a.id",
            [$locationId]
        );
    }

    public function revision(int $locationId): string
    {
        $row = $this->database->fetchOne(
            "SELECT COUNT(*) AS total, COALESCE(MAX(a.updated_at), '') AS changed,
                    COALESCE(MAX(q.version), 0) AS max_version
             FROM qsystem3_asc_items a JOIN qsystem3_queue_entries q ON q.id = a.queue_entry_id
             WHERE q.location_id = ? AND q.state = 'sent_to_asc' AND a.state = 'pending'",
            [$locationId]
        ) ?? [];
        return hash('sha256', implode('|', [(string)($row['total'] ?? 0), (string)($row['changed'] ?? ''), (string)($row['max_version'] ?? 0)]));
    }
}
