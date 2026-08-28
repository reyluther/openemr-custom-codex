<?php

declare(strict_types=1);

namespace QSystem3\Tests\Unit;

use PHPUnit\Framework\TestCase;
use QSystem3\Authorization\AuthorizationInterface;
use QSystem3\Controller\StaffHomeController;
use QSystem3\Http\Request;

final class StaffHomeControllerTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($_SESSION['authUser']);
    }

    public function testAuditorSeesAdministrativeLocationMessage(): void
    {
        $_SESSION['authUser'] = 'ryan';
        $response = (new StaffHomeController(new HomeAuthorization(true), static fn(): int => 0))
            ->index(new Request('GET', '/qsystem3/', [], []));
        self::assertStringContainsString('No active clinic location configured', $this->responseBody($response));
    }

    public function testNonAuditorDoesNotSeeAdministrativeLocationMessage(): void
    {
        $_SESSION['authUser'] = 'jona';
        $response = (new StaffHomeController(new HomeAuthorization(false), static fn(): int => 0))
            ->index(new Request('GET', '/qsystem3/', [], []));
        self::assertStringNotContainsString('No active clinic location configured', $this->responseBody($response));
    }

    public function testAscOnlyAccountRedirectsStraightToAscDashboard(): void
    {
        $_SESSION['authUser'] = 'dvmcasc';
        $response = (new StaffHomeController(new HomeAuthorization(false, true)))
            ->index(new Request('GET', '/qsystem3/', [], []));
        $property = (new \ReflectionClass($response))->getProperty('location');
        $property->setAccessible(true);
        self::assertSame('/qsystem3/asc', $property->getValue($response));
    }

    private function responseBody(object $response): string
    {
        $property = (new \ReflectionClass($response))->getProperty('body');
        $property->setAccessible(true);
        return (string)$property->getValue($response);
    }
}

final class HomeAuthorization implements AuthorizationInterface
{
    public function __construct(private readonly bool $auditor, private readonly bool $ascOnly = false) {}
    public function canAccessStaff(): bool { return true; }
    public function canManageProviderQueue(): bool { return false; }
    public function canManageSecretaryWorkflow(): bool { return !$this->auditor && !$this->ascOnly; }
    public function canManageAscWorkflow(): bool { return $this->ascOnly; }
    public function canViewAuditHistory(): bool { return $this->auditor; }
}
