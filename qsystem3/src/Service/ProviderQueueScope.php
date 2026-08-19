<?php

declare(strict_types=1);

namespace QSystem3\Service;

use QSystem3\Authorization\AuthorizationInterface;
use QSystem3\Contracts\DatabaseAdapterInterface;
use QSystem3\Domain\AssignmentRole;
use QSystem3\Repository\UserLocationRepository;

final class ProviderQueueScope
{
    public function __construct(
        private readonly AuthorizationInterface $authorization,
        private readonly UserLocationRepository $assignments,
        private readonly DatabaseAdapterInterface $database,
    ) {}

    public function requireOwnedEntry(string $username, int $providerId, int $locationId, int $queueEntryId): array
    {
        $this->requireProvider($username, $providerId, $locationId);
        $entry = $this->database->fetchOne(
            'SELECT * FROM qsystem3_queue_entries WHERE id = ? AND provider_id = ? AND location_id = ? LIMIT 1',
            [$queueEntryId, $providerId, $locationId]
        );
        if ($entry === null) {
            throw new \RuntimeException('Queue entry ownership denied.');
        }
        return $entry;
    }

    public function requireProvider(string $username, int $providerId, int $locationId): array
    {
        if (!$this->authorization->canAccessStaff() || !$this->authorization->canManageProviderQueue()) {
            throw new \RuntimeException('Provider queue access denied.');
        }
        $user = $this->database->fetchOne(
            'SELECT id, active, authorized, calendar FROM users WHERE username = ? LIMIT 1', [$username]
        );
        if ($user === null || (int)$user['id'] !== $providerId || (int)$user['active'] !== 1 ||
            (int)$user['authorized'] !== 1 || (int)$user['calendar'] !== 1 ||
            !$this->assignments->hasActive($username, $locationId, AssignmentRole::PROVIDER)) {
            throw new \RuntimeException('Provider location access denied.');
        }
        return $user;
    }
}
