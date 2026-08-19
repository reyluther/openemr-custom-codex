<?php

declare(strict_types=1);

namespace QSystem3\Repository;

use QSystem3\Contracts\DatabaseAdapterInterface;
use QSystem3\Domain\StaleVersionException;
use QSystem3\Infrastructure\Transaction;

final class PendingAdminRepository
{
    public function __construct(private readonly DatabaseAdapterInterface $db) {}

    public function findScoped(int $id, int $location): ?array
    {
        return $this->db->fetchOne('SELECT p.*,u.fname provider_fname,u.lname provider_lname,l.display_name location_name FROM qsystem3_pending_patients p JOIN qsystem3_locations l ON l.id=p.location_id JOIN users u ON u.id=p.provider_id WHERE p.id=? AND p.location_id=?', [$id, $location]);
    }

    public function list(int $location): array
    {
        return $this->db->fetchAll("SELECT p.id,p.public_reference,p.display_name_snapshot,p.date_of_birth,p.status,p.possible_duplicate,p.version,p.submitted_at,u.fname provider_fname,u.lname provider_lname,l.display_name location_name FROM qsystem3_pending_patients p JOIN qsystem3_locations l ON l.id=p.location_id JOIN users u ON u.id=p.provider_id WHERE p.location_id=? AND p.status IN('pending_review','needs_correction','recovery_required') ORDER BY p.submitted_at,p.id LIMIT 100", [$location]);
    }

    public function edit(int $id, int $version, int $location, array $data, string $username): void
    {
        Transaction::run($this->db, function () use ($id, $version, $location, $data, $username): void {
            $row = $this->db->fetchOne('SELECT * FROM qsystem3_pending_patients WHERE id=? AND location_id=? FOR UPDATE', [$id, $location]);
            if ($row === null || (int)$row['version'] !== $version || !in_array((string)$row['status'], ['pending_review', 'needs_correction', 'recovery_required'], true)) throw new StaleVersionException();
            $old = json_decode((string)$row['registration_payload'], true, 32, JSON_THROW_ON_ERROR);
            $changed = $this->db->execute(
                'UPDATE qsystem3_pending_patients SET registration_payload=?,display_name_snapshot=?,date_of_birth=?,version=version+1,updated_at=NOW(6) WHERE id=? AND location_id=? AND version=?',
                [json_encode($data, JSON_THROW_ON_ERROR), trim($data['first_name'].' '.$data['last_name']), $data['dob'], $id, $location, $version]
            );
            if ($changed !== 1) throw new StaleVersionException();
            $this->db->execute(
                "INSERT INTO qsystem3_pending_patient_history(pending_patient_id,from_status,to_status,actor_type,actor_username,change_summary,occurred_at) VALUES(?,?,?,'secretary',?,?,NOW(6))",
                [$id, $row['status'], $row['status'], $username, json_encode(['edited_fields'=>array_keys(array_diff_assoc($data, $old))], JSON_THROW_ON_ERROR)]
            );
        });
    }
}
