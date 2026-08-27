<?php

declare(strict_types=1);

namespace QSystem3\Repository;

use QSystem3\Contracts\DatabaseAdapterInterface;

final class AsrRepository
{
    public function __construct(private readonly DatabaseAdapterInterface $database)
    {
    }

    public function forQueueEntry(int $queueId, int $locationId): ?array
    {
        return $this->database->fetchOne(
            "SELECT q.id AS queue_id, q.patient_pid, q.provider_id, q.location_id, q.state,
                    p.fname, p.mname, p.lname, p.DOB AS date_of_birth,
                    COALESCE(sx.title, p.sex) AS sex, COALESCE(ms.title, p.status) AS marital_status,
                    p.street, p.city, p.state AS address_state,
                    p.postal_code, p.country_code, p.phone_cell, p.phone_home,
                    a.procedure_name, a.notes AS special_instructions, a.created_at AS asc_transferred_at,
                    u.fname AS provider_fname, u.mname AS provider_mname, u.lname AS provider_lname,
                    (SELECT COUNT(*) FROM qsystem3_queue_entries prior
                     WHERE prior.patient_pid = q.patient_pid AND prior.id < q.id) AS previous_visit_count
             FROM qsystem3_queue_entries q
             JOIN qsystem3_locations l ON l.id = q.location_id AND l.location_code = 'dvmc'
             JOIN patient_data p ON p.pid = q.patient_pid
             JOIN qsystem3_asc_items a ON a.queue_entry_id = q.id
             LEFT JOIN list_options sx ON sx.list_id = 'sex' AND sx.option_id = p.sex AND sx.activity = 1
             LEFT JOIN list_options ms ON ms.list_id = 'marital' AND ms.option_id = p.status AND ms.activity = 1
             LEFT JOIN users u ON u.id = q.provider_id
             WHERE q.id = ? AND q.location_id = ? AND q.state = 'sent_to_asc'
             LIMIT 1",
            [$queueId, $locationId]
        );
    }
}
