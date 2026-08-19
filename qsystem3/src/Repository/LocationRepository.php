<?php

declare(strict_types=1);

namespace QSystem3\Repository;

use QSystem3\Contracts\DatabaseAdapterInterface;

final class LocationRepository
{
    public function __construct(private readonly DatabaseAdapterInterface $database)
    {
    }

    public function create(string $code, string $name, string $workflowType): int
    {
        $this->database->execute(
            'INSERT INTO qsystem3_locations (location_code, display_name, workflow_type, created_at, updated_at)
             VALUES (?, ?, ?, NOW(6), NOW(6))',
            [$code, $name, $workflowType]
        );
        return $this->database->lastInsertId();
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
            'SELECT * FROM qsystem3_locations WHERE active = 1 ORDER BY display_name, id'
        );
    }
}
