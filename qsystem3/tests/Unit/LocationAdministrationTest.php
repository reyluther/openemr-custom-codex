<?php

declare(strict_types=1);

namespace QSystem3\Tests\Unit;

use PHPUnit\Framework\TestCase;
use QSystem3\Domain\StaleVersionException;
use QSystem3\Repository\AdminAuditRepository;
use QSystem3\Repository\LocationRepository;
use QSystem3\Repository\UserLocationRepository;
use QSystem3\Service\LocationAdministrationService;
use QSystem3\Service\OpenEmrStaffEligibility;
use QSystem3\Tests\Support\FakeDatabaseAdapter;

final class LocationAdministrationTest extends TestCase
{
    public function testInvalidRoleIsRejectedBeforeAnyWrite(): void
    {
        $db = new FakeDatabaseAdapter();
        $this->expectException(\InvalidArgumentException::class);
        $this->service($db)->assign('jona', 1, 'doctor', 'ryan');
        self::assertSame(0, $db->begins);
    }

    public function testStaleLocationUpdateRollsBackWithoutAudit(): void
    {
        $db = new FakeDatabaseAdapter(); $db->executeResults = [0];
        try { $this->service($db)->updateLocation(1, 2, 'Changed', null, 10, true, 'ryan'); self::fail('Expected stale rejection.'); }
        catch (StaleVersionException) {}
        self::assertSame(1, $db->begins); self::assertSame(0, $db->commits); self::assertSame(1, $db->rollbacks);
        self::assertCount(1, $db->queries);
    }

    public function testFutureLocationCanBeCreatedFromValidatedInputWithoutSourceChange(): void
    {
        $db = new FakeDatabaseAdapter(); $db->oneResults = [['id' => 12, 'name' => 'Future Clinic'], ['id' => 9, 'location_code' => 'future-clinic']];
        self::assertSame(9, $this->service($db)->createLocation(12, 'future-clinic', 'New site', 30, 'ryan'));
        self::assertSame(1, $db->commits);
        self::assertSame([12], $db->queries[0]['parameters']);
        self::assertSame([12, 'future-clinic', 'Future Clinic', 'New site', 'clinic', 30], $db->queries[1]['parameters']);
        self::assertStringContainsString('qsystem3_admin_audit', $db->queries[3]['sql']);
    }

    public function testDeactivationRecordsResponsibleAdministratorAndAuditInOneTransaction(): void
    {
        $db = new FakeDatabaseAdapter();
        $this->service($db)->deactivateAssignment(5, 1, 2, 'ryan');
        self::assertSame(1, $db->begins); self::assertSame(1, $db->commits);
        self::assertStringContainsString('deactivated_by', $db->queries[0]['sql']);
        self::assertStringContainsString('qsystem3_admin_audit', $db->queries[1]['sql']);
    }

    private function service(FakeDatabaseAdapter $db): LocationAdministrationService
    {
        return new LocationAdministrationService($db, new LocationRepository($db), new UserLocationRepository($db),
            new AdminAuditRepository($db), new OpenEmrStaffEligibility($db, static fn(): bool => true));
    }
}
