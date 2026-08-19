<?php

declare(strict_types=1);

namespace QSystem3\Repository;

use QSystem3\Contracts\DatabaseAdapterInterface;
use QSystem3\Scheduling\SchedulerState;

final class SchedulerStateRepository
{
    public function __construct(private readonly DatabaseAdapterInterface $database)
    {
    }

    public function getForUpdate(int $providerId, int $locationId): SchedulerState
    {
        $this->database->execute(
            'INSERT INTO qsystem3_scheduler_state (provider_id, location_id, cursor_position, updated_at)
             VALUES (?, ?, 0, NOW(6))
             ON DUPLICATE KEY UPDATE updated_at = updated_at',
            [$providerId, $locationId]
        );
        $row = $this->database->fetchOne(
            'SELECT cursor_position FROM qsystem3_scheduler_state
             WHERE provider_id = ? AND location_id = ? FOR UPDATE',
            [$providerId, $locationId]
        );
        return new SchedulerState((int)($row['cursor_position'] ?? 0));
    }

    public function save(int $providerId, int $locationId, SchedulerState $state): void
    {
        $this->database->execute(
            'UPDATE qsystem3_scheduler_state SET cursor_position = ?, updated_at = NOW(6)
             WHERE provider_id = ? AND location_id = ?',
            [$state->cursor, $providerId, $locationId]
        );
    }
}
