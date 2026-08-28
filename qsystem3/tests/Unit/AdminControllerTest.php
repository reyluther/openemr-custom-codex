<?php

declare(strict_types=1);

namespace QSystem3\Tests\Unit;

use PHPUnit\Framework\TestCase;
use QSystem3\Authorization\AuthorizationInterface;
use QSystem3\Controller\AdminController;
use QSystem3\Http\Request;
use QSystem3\Repository\AdminAuditRepository;
use QSystem3\Repository\LocationRepository;
use QSystem3\Repository\UserLocationRepository;
use QSystem3\Service\LocationAdministrationService;
use QSystem3\Service\OpenEmrStaffEligibility;
use QSystem3\Tests\Support\FakeDatabaseAdapter;
use QSystem3\View\AdminView;

final class AdminControllerTest extends TestCase
{
    public function testAccessAndAuditAreBothRequired(): void
    {
        self::assertSame(403, $this->responseStatus($this->controller(new AdminAuthorization(true, false))->index(new Request('GET', '/qsystem3/admin/locations', [], []))));
        self::assertSame(403, $this->responseStatus($this->controller(new AdminAuthorization(false, true))->index(new Request('GET', '/qsystem3/admin/locations', [], []))));
    }

    public function testMutationsRejectGetBeforeAnyWrite(): void
    {
        self::assertSame(405, $this->responseStatus($this->controller(new AdminAuthorization(true, true))->assign(new Request('GET', '/qsystem3/admin/assignments/create', [], []))));
    }

    private function controller(AuthorizationInterface $authorization): AdminController
    {
        $db = new FakeDatabaseAdapter(); $locations = new LocationRepository($db); $assignments = new UserLocationRepository($db);
        $eligibility = new OpenEmrStaffEligibility($db, static fn(): bool => true);
        return new AdminController($authorization, $locations, $assignments, $eligibility,
            new LocationAdministrationService($db, $locations, $assignments, new AdminAuditRepository($db), $eligibility), new AdminView());
    }

    private function responseStatus(object $response): int
    {
        $property = (new \ReflectionClass($response))->getProperty('status'); $property->setAccessible(true); return (int)$property->getValue($response);
    }
}

final class AdminAuthorization implements AuthorizationInterface
{
    public function __construct(private readonly bool $access, private readonly bool $audit) {}
    public function canAccessStaff(): bool { return $this->access; }
    public function canManageProviderQueue(): bool { return false; }
    public function canManageSecretaryWorkflow(): bool { return false; }
    public function canManageAscWorkflow(): bool { return false; }
    public function canViewAuditHistory(): bool { return $this->audit; }
}
