<?php

declare(strict_types=1);

namespace QSystem3\Service;

use QSystem3\Repository\UserLocationRepository;

final class LocationContext
{
    private const SESSION_KEY = 'qsystem3_location_by_role';

    public function __construct(private readonly UserLocationRepository $assignments) {}

    public function locations(string $username, string $role): array
    {
        return $this->assignments->activeForUser($username, $role);
    }

    public function selected(string $username, string $role): ?array
    {
        $locations = $this->locations($username, $role);
        if ($locations === []) {
            unset($_SESSION[self::SESSION_KEY][$role]);
            return null;
        }
        $selected = count($locations) === 1 ? (int)$locations[0]['location_id'] : (int)($_SESSION[self::SESSION_KEY][$role] ?? 0);
        foreach ($locations as $location) {
            if ((int)$location['location_id'] === $selected) {
                $_SESSION[self::SESSION_KEY][$role] = $selected;
                return $location;
            }
        }
        unset($_SESSION[self::SESSION_KEY][$role]);
        return null;
    }

    public function select(string $username, string $role, int $locationId): void
    {
        if (!$this->assignments->hasActive($username, $locationId, $role)) {
            throw new \InvalidArgumentException('Clinic location is not assigned to this user.');
        }
        $_SESSION[self::SESSION_KEY][$role] = $locationId;
    }
}
