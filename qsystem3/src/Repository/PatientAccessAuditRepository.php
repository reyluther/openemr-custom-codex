<?php

declare(strict_types=1);

namespace QSystem3\Repository;

use QSystem3\Contracts\DatabaseAdapterInterface;

final class PatientAccessAuditRepository
{
    private const ACTIONS = ['patient_search', 'patient_summary_view'];

    public function __construct(private readonly DatabaseAdapterInterface $database)
    {
    }

    public function append(
        ?int $patientPid,
        int $actorUserId,
        string $actorUsername,
        int $locationId,
        string $action,
        string $routeContext,
        array $metadata = [],
    ): int {
        if ($patientPid !== null && $patientPid < 1) {
            throw new \InvalidArgumentException('Invalid patient identifier.');
        }
        if ($actorUserId < 1 || $locationId < 1 || trim($actorUsername) === '' || !in_array($action, self::ACTIONS, true)) {
            throw new \InvalidArgumentException('Invalid audit identity or action.');
        }
        if (!in_array($routeContext, ['secretary_patient_search', 'secretary_patient_summary'], true)) {
            throw new \InvalidArgumentException('Invalid audit context.');
        }

        $safeMetadata = array_intersect_key($metadata, array_flip(['result_count', 'filter_count', 'queue_context_present']));
        $encoded = $safeMetadata === [] ? null : json_encode($safeMetadata, JSON_THROW_ON_ERROR);
        $this->database->execute(
            'INSERT INTO qsystem3_patient_access_audit
             (patient_pid, actor_user_id, actor_username, location_id, action, route_context, metadata, created_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, NOW(6))',
            [$patientPid, $actorUserId, $actorUsername, $locationId, $action, $routeContext, $encoded]
        );
        return $this->database->lastInsertId();
    }
}
