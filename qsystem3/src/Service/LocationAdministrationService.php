<?php

declare(strict_types=1);

namespace QSystem3\Service;

use QSystem3\Contracts\DatabaseAdapterInterface;
use QSystem3\Infrastructure\Transaction;
use QSystem3\Repository\AdminAuditRepository;
use QSystem3\Repository\LocationRepository;
use QSystem3\Repository\UserLocationRepository;

final class LocationAdministrationService
{
    public function __construct(
        private readonly DatabaseAdapterInterface $database,
        private readonly LocationRepository $locations,
        private readonly UserLocationRepository $assignments,
        private readonly AdminAuditRepository $audit,
        private readonly OpenEmrStaffEligibility $eligibility,
    ) {}

    public function createLocation(int $facilityId, string $code, ?string $description, int $order, string $actor): int
    {
        $code = strtolower(trim($code));
        $facility = $this->locations->openEmrFacility($facilityId);
        $name = trim((string)($facility['name'] ?? ''));
        if ($facilityId < 1 || $facility === null || !preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/', $code) || strlen($code) > 64 || $name === '' || mb_strlen($name) > 150 || $order < 0 || $order > 100000) {
            throw new \InvalidArgumentException('Invalid location details.');
        }
        return Transaction::run($this->database, function () use ($facilityId, $code, $name, $description, $order, $actor): int {
            $id = $this->locations->create($facilityId, $code, $name, 'clinic', $this->description($description), $order);
            $this->audit->append($actor, 'location_created', 'location', $id, $id, ['location_code' => $code, 'openemr_facility_id' => $facilityId, 'active' => true]);
            return $id;
        });
    }

    public function updateLocation(int $id, int $version, string $name, ?string $description, int $order, bool $active, string $actor): void
    {
        $name = trim($name);
        if ($id < 1 || $version < 1 || $name === '' || mb_strlen($name) > 150 || $order < 0 || $order > 100000) {
            throw new \InvalidArgumentException('Invalid location details.');
        }
        Transaction::run($this->database, function () use ($id, $version, $name, $description, $order, $active, $actor): void {
            $this->locations->update($id, $version, $name, $this->description($description), $order, $active);
            $this->audit->append($actor, 'location_updated', 'location', $id, $id, ['active' => $active]);
        });
    }

    public function assign(string $username, int $locationId, string $role, string $actor): int
    {
        $this->eligibility->requireEligible($username, $role);
        $location = $this->locations->findActive($locationId);
        if ($location === null) { throw new \InvalidArgumentException('Assignments require an active location.'); }
        return Transaction::run($this->database, function () use ($username, $locationId, $role, $actor): int {
            $id = $this->assignments->assign($username, $locationId, $role, $actor);
            $this->audit->append($actor, 'assignment_created', 'assignment', $id, $locationId, ['username' => $username, 'assignment_role' => $role]);
            return $id;
        });
    }

    public function deactivateAssignment(int $id, int $version, int $locationId, string $actor): void
    {
        Transaction::run($this->database, function () use ($id, $version, $locationId, $actor): void {
            $this->assignments->deactivate($id, $version, $actor);
            $this->audit->append($actor, 'assignment_deactivated', 'assignment', $id, $locationId);
        });
    }

    private function description(?string $value): ?string
    {
        $value = trim((string)$value);
        if (mb_strlen($value) > 500) { throw new \InvalidArgumentException('Location description is too long.'); }
        return $value === '' ? null : $value;
    }
}
