<?php

declare(strict_types=1);

namespace QSystem3\Tests\Unit;

use PHPUnit\Framework\TestCase;
use QSystem3\Authorization\AuthorizationInterface;
use QSystem3\Controller\SecretaryController;
use QSystem3\Http\Request;
use QSystem3\Repository\PatientAccessAuditRepository;
use QSystem3\Repository\SecretaryQueueRepository;
use QSystem3\Service\PatientSearchService;
use QSystem3\Service\PatientSummaryService;
use QSystem3\Tests\Support\FakeDatabaseAdapter;
use QSystem3\View\SecretaryView;
use QSystem3\Service\LocationContext;
use QSystem3\Repository\UserLocationRepository;

final class SecretaryControllerTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($_SESSION['authUser'], $_SESSION['authUserID']);
    }

    public function testJonaIsAllowedToOpenSecretaryDashboard(): void
    {
        $_SESSION['authUser'] = 'jona';
        $_SESSION['authUserID'] = 7;
        $db = new FakeDatabaseAdapter();
        $db->allResults = [[], []];
        $db->oneResults = [null, ['total' => 0]];
        $response = $this->controller(new Phase3Authorization(true, true), $db)->dashboard(new Request('GET', '/qsystem3/secretary', [], []));
        self::assertSame(200, $this->responseStatus($response));
        self::assertStringContainsString('Queue setup is not complete', $this->responseBody($response));
    }

    /** @dataProvider deniedUsers */
    public function testNonSecretaryRolesAreDenied(string $username): void
    {
        $_SESSION['authUser'] = $username;
        $_SESSION['authUserID'] = 1;
        $response = $this->controller(new Phase3Authorization(true, false), new FakeDatabaseAdapter())
            ->dashboard(new Request('GET', '/qsystem3/secretary', [], []));
        self::assertSame(403, $this->responseStatus($response));
    }

    public static function deniedUsers(): array
    {
        return [['ryan'], ['jop'], ['dvmcradio']];
    }

    public function testUnauthenticatedRequestIsDenied(): void
    {
        $response = $this->controller(new Phase3Authorization(false, false), new FakeDatabaseAdapter())
            ->dashboard(new Request('GET', '/qsystem3/secretary', [], []));
        self::assertSame(403, $this->responseStatus($response));
    }

    public function testNonGetSecretaryRequestIsRejected(): void
    {
        $_SESSION['authUser'] = 'jona';
        $_SESSION['authUserID'] = 7;
        $response = $this->controller(new Phase3Authorization(true, true), new FakeDatabaseAdapter())
            ->dashboard(new Request('POST', '/qsystem3/secretary', [], []));
        self::assertSame(405, $this->responseStatus($response));
    }

    public function testPatientSummaryRequiresSuccessfulAuditEvent(): void
    {
        $_SESSION['authUser'] = 'jona';
        $_SESSION['authUserID'] = 7;
        $db = $this->summaryDatabase();
        $response = $this->controller(new Phase3Authorization(true, true), $db)
            ->patientSummary(new Request('GET', '/qsystem3/secretary/patient-summary', ['pid' => '4'], []));

        self::assertSame(200, $this->responseStatus($response));
        self::assertTrue((bool)array_filter($db->queries, static fn(array $query): bool => str_contains($query['sql'], 'INSERT INTO qsystem3_patient_access_audit')));
    }

    public function testAuditFailureDeniesPatientSummaryWithoutPatientOutput(): void
    {
        $_SESSION['authUser'] = 'jona';
        $_SESSION['authUserID'] = 7;
        $db = $this->summaryDatabase();
        $db->failExecute = true;
        $response = $this->controller(new Phase3Authorization(true, true), $db)
            ->patientSummary(new Request('GET', '/qsystem3/secretary/patient-summary', ['pid' => '4'], []));

        self::assertSame(503, $this->responseStatus($response));
        self::assertStringNotContainsString('Private Test', $this->responseBody($response));
    }

    private function controller(AuthorizationInterface $authorization, FakeDatabaseAdapter $db): SecretaryController
    {
        return new SecretaryController(
            $authorization,
            new SecretaryQueueRepository($db),
            new PatientSearchService($db),
            new PatientSummaryService($db),
            new PatientAccessAuditRepository($db),
            new SecretaryView(),
            new LocationContext(new UserLocationRepository($db)),
        );
    }

    private function summaryDatabase(): FakeDatabaseAdapter
    {
        $db = new FakeDatabaseAdapter();
        $db->oneResults = [[
            'pid' => 4, 'fname' => 'Private', 'mname' => '', 'lname' => 'Test', 'date_of_birth' => '1990-01-01',
            'sex' => 'Female', 'phone_home' => '', 'phone_cell' => '', 'street' => '', 'city' => '', 'state' => '',
            'postal_code' => '', 'assigned_provider_id' => null, 'provider_fname' => '', 'provider_lname' => '',
        ], null];
        $location = [['location_id' => 2, 'display_name' => 'DVMC Bone and Joints Clinic', 'display_order' => 1]];
        $db->allResults = [$location, $location, []];
        return $db;
    }

    private function responseStatus(object $response): int
    {
        $property = (new \ReflectionClass($response))->getProperty('status');
        $property->setAccessible(true);
        return (int)$property->getValue($response);
    }

    private function responseBody(object $response): string
    {
        $property = (new \ReflectionClass($response))->getProperty('body');
        $property->setAccessible(true);
        return (string)$property->getValue($response);
    }
}

final class Phase3Authorization implements AuthorizationInterface
{
    public function __construct(private readonly bool $access, private readonly bool $secretary) {}
    public function canAccessStaff(): bool { return $this->access; }
    public function canManageProviderQueue(): bool { return false; }
    public function canManageSecretaryWorkflow(): bool { return $this->secretary; }
    public function canManageAscWorkflow(): bool { return false; }
    public function canViewAuditHistory(): bool { return false; }
}
