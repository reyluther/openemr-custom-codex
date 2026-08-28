<?php

declare(strict_types=1);

namespace QSystem3\Tests\Unit;

use PHPUnit\Framework\TestCase;
use QSystem3\Authorization\AuthorizationInterface;
use QSystem3\Repository\UserLocationRepository;
use QSystem3\Service\ProviderQueueScope;
use QSystem3\Tests\Support\FakeDatabaseAdapter;

final class ProviderQueueScopeTest extends TestCase
{
    public function testProviderCanOnlyOpenOwnedEntryAtAssignedLocation(): void
    {
        $db = new FakeDatabaseAdapter();
        $db->oneResults = [['id' => 8, 'active' => 1, 'authorized' => 1, 'calendar' => 1], ['id' => 2], ['id' => 44, 'provider_id' => 8, 'location_id' => 2]];
        $entry = (new ProviderQueueScope(new ProviderAuthorization(), new UserLocationRepository($db), $db))->requireOwnedEntry('ryan', 8, 2, 44);
        self::assertSame(44, $entry['id']);
        self::assertSame([44, 8, 2], $db->queries[2]['parameters']);
    }

    public function testAnotherProvidersEntryIsDenied(): void
    {
        $db = new FakeDatabaseAdapter();
        $db->oneResults = [['id' => 8, 'active' => 1, 'authorized' => 1, 'calendar' => 1], ['id' => 2], null];
        $this->expectException(\RuntimeException::class);
        (new ProviderQueueScope(new ProviderAuthorization(), new UserLocationRepository($db), $db))->requireOwnedEntry('ryan', 8, 2, 45);
    }
}

final class ProviderAuthorization implements AuthorizationInterface
{
    public function canAccessStaff(): bool { return true; }
    public function canManageProviderQueue(): bool { return true; }
    public function canManageSecretaryWorkflow(): bool { return false; }
    public function canManageAscWorkflow(): bool { return false; }
    public function canViewAuditHistory(): bool { return false; }
}
