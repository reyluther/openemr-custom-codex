<?php

declare(strict_types=1);

namespace QSystem3\Repository;

use QSystem3\Contracts\DatabaseAdapterInterface;
use QSystem3\Domain\AssignmentRole;
use QSystem3\Domain\StaleVersionException;

final class UserLocationRepository
{
    public function __construct(private readonly DatabaseAdapterInterface $database) {}

    public function activeForUser(string $username, ?string $role = null): array
    {
        $sql = 'SELECT ul.*, l.location_code, l.display_name, l.description, l.display_order
                FROM qsystem3_user_locations ul JOIN qsystem3_locations l ON l.id = ul.location_id
                WHERE ul.username = ? AND ul.active = 1 AND l.active = 1';
        $parameters = [$username];
        if ($role !== null) {
            $sql .= ' AND ul.assignment_role = ?';
            $parameters[] = AssignmentRole::requireValid($role);
        }
        return $this->database->fetchAll($sql . ' ORDER BY l.display_order, l.display_name, l.id', $parameters);
    }

    public function hasActive(string $username, int $locationId, string $role): bool
    {
        return $this->database->fetchOne(
            'SELECT ul.id FROM qsystem3_user_locations ul JOIN qsystem3_locations l ON l.id = ul.location_id
             WHERE ul.username = ? AND ul.location_id = ? AND ul.assignment_role = ?
               AND ul.active = 1 AND l.active = 1 LIMIT 1',
            [$username, $locationId, AssignmentRole::requireValid($role)]
        ) !== null;
    }

    public function assign(string $username, int $locationId, string $role, string $actor): int
    {
        AssignmentRole::requireValid($role);
        $this->database->execute(
            'INSERT INTO qsystem3_user_locations
             (username, location_id, assignment_role, active, created_by, created_at, updated_by, updated_at)
             VALUES (?, ?, ?, 1, ?, NOW(6), ?, NOW(6))',
            [$username, $locationId, $role, $actor, $actor]
        );
        $created = $this->database->fetchOne(
            'SELECT id FROM qsystem3_user_locations WHERE username = ? AND location_id = ? AND assignment_role = ? AND active = 1 LIMIT 1',
            [$username, $locationId, $role]
        );
        if ($created === null) { throw new \RuntimeException('Created assignment could not be resolved.'); }
        return (int)$created['id'];
    }

    public function deactivate(int $id, int $version, string $actor): void
    {
        $changed = $this->database->execute(
            'UPDATE qsystem3_user_locations SET active = 0, version = version + 1, updated_by = ?,
                    updated_at = NOW(6), deactivated_by = ?, deactivated_at = NOW(6)
             WHERE id = ? AND version = ? AND active = 1',
            [$actor, $actor, $id, $version]
        );
        if ($changed !== 1) {
            throw new StaleVersionException('Assignment is inactive or changed since the page was loaded.');
        }
    }

    public function allWithLocations(): array
    {
        return $this->database->fetchAll(
            'SELECT ul.*, l.location_code, l.display_name FROM qsystem3_user_locations ul
             JOIN qsystem3_locations l ON l.id = ul.location_id
             ORDER BY ul.active DESC, l.display_order, l.display_name, ul.username, ul.assignment_role, ul.created_at DESC'
        );
    }
}
