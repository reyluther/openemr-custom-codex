<?php

declare(strict_types=1);

namespace QSystem3\Repository;

use QSystem3\Contracts\DatabaseAdapterInterface;

final class PendingPatientRepository
{
    public function __construct(private readonly DatabaseAdapterInterface $database)
    {
    }

    public function create(array $pending): int
    {
        $payload = json_encode($pending['registration_payload'] ?? [], JSON_THROW_ON_ERROR);
        $this->database->execute(
            'INSERT INTO qsystem3_pending_patients
             (patient_pid, provider_id, location_id, language_code, display_name_snapshot, date_of_birth,
              registration_payload, status, submitted_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW(6))',
            [
                $pending['patient_pid'] ?? null,
                $pending['provider_id'],
                $pending['location_id'],
                $pending['language_code'],
                $pending['display_name_snapshot'],
                $pending['date_of_birth'] ?? null,
                $payload,
                $pending['status'] ?? 'pending',
            ]
        );
        return $this->database->lastInsertId();
    }

    /** @return array<string, mixed>|null */
    public function find(int $pendingId): ?array
    {
        return $this->database->fetchOne(
            'SELECT * FROM qsystem3_pending_patients WHERE id = ?',
            [$pendingId]
        );
    }

    public function markReviewed(int $pendingId, int $reviewedByUserId, string $status): void
    {
        $this->database->execute(
            'UPDATE qsystem3_pending_patients
             SET status = ?, reviewed_at = NOW(6), reviewed_by_user_id = ?
             WHERE id = ?',
            [$status, $reviewedByUserId, $pendingId]
        );
    }

    /** @return list<array<string, mixed>> */
    public function pending(): array
    {
        return $this->database->fetchAll(
            "SELECT * FROM qsystem3_pending_patients WHERE status = 'pending' ORDER BY submitted_at, id"
        );
    }
}
