<?php

declare(strict_types=1);

namespace QSystem3\Repository;

use QSystem3\Contracts\DatabaseAdapterInterface;

final class AdminAuditRepository
{
    private const ACTIONS = ['location_created', 'location_updated', 'assignment_created', 'assignment_deactivated'];

    public function __construct(private readonly DatabaseAdapterInterface $database) {}

    public function append(string $actor, string $action, string $entityType, ?int $entityId, ?int $locationId, array $metadata = []): void
    {
        if (trim($actor) === '' || !in_array($action, self::ACTIONS, true) || !in_array($entityType, ['location', 'assignment'], true)) {
            throw new \InvalidArgumentException('Invalid administrative audit event.');
        }
        $safe = array_intersect_key($metadata, array_flip(['username', 'assignment_role', 'location_code', 'active']));
        $this->database->execute(
            'INSERT INTO qsystem3_admin_audit (actor_username, action, entity_type, entity_id, location_id, metadata, created_at)
             VALUES (?, ?, ?, ?, ?, ?, NOW(6))',
            [$actor, $action, $entityType, $entityId, $locationId, $safe === [] ? null : json_encode($safe, JSON_THROW_ON_ERROR)]
        );
    }
}
