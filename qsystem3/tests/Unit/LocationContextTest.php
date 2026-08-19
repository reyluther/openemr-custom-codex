<?php

declare(strict_types=1);

namespace QSystem3\Tests\Unit;

use PHPUnit\Framework\TestCase;
use QSystem3\Repository\UserLocationRepository;
use QSystem3\Service\LocationContext;
use QSystem3\Tests\Support\FakeDatabaseAdapter;

final class LocationContextTest extends TestCase
{
    protected function tearDown(): void { unset($_SESSION['qsystem3_location_by_role']); }

    public function testNoAssignmentProducesSafeEmptyState(): void
    {
        $db = new FakeDatabaseAdapter(); $db->allResults = [[]];
        self::assertNull((new LocationContext(new UserLocationRepository($db)))->selected('jona', 'secretary'));
    }

    public function testOneLocationIsAutomaticallySelected(): void
    {
        $db = new FakeDatabaseAdapter(); $db->allResults = [[['location_id' => 4, 'display_name' => 'DVMC']]];
        self::assertSame(4, (int)(new LocationContext(new UserLocationRepository($db)))->selected('jona', 'secretary')['location_id']);
    }

    public function testTamperedSelectionIsRejectedByCurrentAssignmentQuery(): void
    {
        $db = new FakeDatabaseAdapter(); $db->oneResults = [null];
        $this->expectException(\InvalidArgumentException::class);
        (new LocationContext(new UserLocationRepository($db)))->select('jona', 'secretary', 99);
    }
}
