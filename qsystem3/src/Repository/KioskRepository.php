<?php

declare(strict_types=1);

namespace QSystem3\Repository;

use QSystem3\Contracts\DatabaseAdapterInterface;

final class KioskRepository
{
    public function __construct(private readonly DatabaseAdapterInterface $database)
    {
    }

    public function activeLocation(string $code): ?array
    {
        return $this->database->fetchOne(
            'SELECT l.id, l.location_code, l.display_name
             FROM qsystem3_locations l
             JOIN facility f ON f.id = l.openemr_facility_id
             WHERE l.location_code = ? AND l.active = 1 AND f.service_location = 1
             LIMIT 1',
            [$code]
        );
    }

    public function activePatients(int $locationId): array
    {
        return $this->database->fetchAll(
            "SELECT id, patient_pid, display_name_snapshot, state, version, last_called_at,
                    enqueued_at, manual_position
             FROM qsystem3_queue_entries
             WHERE location_id = ? AND active = 1
               AND state IN ('waiting', 'called', 'no_response', 'awaiting_lab_xray', 'lab_xray_returned')
             ORDER BY CASE state WHEN 'called' THEN 0 WHEN 'lab_xray_returned' THEN 1
                       WHEN 'waiting' THEN 2 WHEN 'awaiting_lab_xray' THEN 3 ELSE 4 END,
                      CASE WHEN manual_position IS NULL THEN 1 ELSE 0 END,
                      manual_position, enqueued_at, id",
            [$locationId]
        );
    }
}
