<?php

declare(strict_types=1);

namespace QSystem3\Repository;

use QSystem3\Contracts\DatabaseAdapterInterface;

final class LocationRepository
{
    public function __construct(private readonly DatabaseAdapterInterface $database)
    {
    }

    public function create(int $facilityId, string $code, string $name, string $workflowType = 'clinic', ?string $description = null, int $displayOrder = 100): int
    {
        $this->database->execute(
            'INSERT INTO qsystem3_locations (openemr_facility_id, location_code, display_name, description, workflow_type, display_order, created_at, updated_at)
             VALUES (?, ?, ?, ?, ?, ?, NOW(6), NOW(6))',
            [$facilityId, $code, $name, $description, $workflowType, $displayOrder]
        );
        $created = $this->findByCode($code);
        if ($created === null) {
            throw new \RuntimeException('Created location could not be resolved.');
        }
        return (int)$created['id'];
    }

    public function openEmrFacility(int $facilityId): ?array
    {
        return $this->database->fetchOne('SELECT id, name FROM facility WHERE id = ? AND service_location = 1 LIMIT 1', [$facilityId]);
    }

    public function availableOpenEmrFacilities(): array
    {
        return $this->database->fetchAll('SELECT f.id, f.name FROM facility f LEFT JOIN qsystem3_locations l ON l.openemr_facility_id=f.id WHERE f.service_location=? AND l.id IS NULL ORDER BY f.name,f.id',[1]);
    }

    /** @return array<string, mixed>|null */
    public function findActive(int $locationId): ?array
    {
        return $this->database->fetchOne(
            'SELECT * FROM qsystem3_locations WHERE id = ? AND active = 1',
            [$locationId]
        );
    }

    /** @return list<array<string, mixed>> */
    public function allActive(): array
    {
        return $this->database->fetchAll(
            'SELECT * FROM qsystem3_locations WHERE active = 1 ORDER BY display_order, display_name, id'
        );
    }

    public function find(int $locationId): ?array
    {
        return $this->database->fetchOne('SELECT * FROM qsystem3_locations WHERE id = ?', [$locationId]);
    }

    public function findByCode(string $code): ?array
    {
        return $this->database->fetchOne('SELECT * FROM qsystem3_locations WHERE location_code = ?', [$code]);
    }

    public function all(): array
    {
        return $this->database->fetchAll('SELECT * FROM qsystem3_locations ORDER BY display_order, display_name, id');
    }

    public function update(int $id, int $version, string $name, ?string $description, int $displayOrder, bool $active): void
    {
        $changed = $this->database->execute(
            'UPDATE qsystem3_locations SET display_name = ?, description = ?, display_order = ?, active = ?,
                    version = version + 1, updated_at = NOW(6) WHERE id = ? AND version = ?',
            [$name, $description, $displayOrder, $active ? 1 : 0, $id, $version]
        );
        if ($changed !== 1) {
            throw new \QSystem3\Domain\StaleVersionException('Location changed since the page was loaded.');
        }
    }
}
