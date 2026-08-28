<?php

declare(strict_types=1);

namespace QSystem3\Tests\Unit;

use PHPUnit\Framework\TestCase;
use QSystem3\Authorization\AuthorizationInterface;
use QSystem3\Http\Request;
use QSystem3\Http\Router;

final class RouterTest extends TestCase
{
    public function testKnownFrontControllerRouteRequiresStaffAuthorization(): void
    {
        $response = (new Router(new FakeAuthorization(false)))->dispatch(
            new Request('GET', '/qsystem3/', [], [])
        );

        self::assertSame(403, $this->statusOf($response));
    }

    public function testKnownFrontControllerRouteIsAvailableToAuthorizedStaff(): void
    {
        $_SESSION['authUser'] = 'test-user';
        $response = (new Router(new FakeAuthorization(true)))->dispatch(
            new Request('GET', '/qsystem3/public/index.php', [], [])
        );

        self::assertSame(200, $this->statusOf($response));
        unset($_SESSION['authUser']);
    }

    public function testUnknownRouteReturnsNotFound(): void
    {
        $response = (new Router(new FakeAuthorization(true)))->dispatch(
            new Request('GET', '/qsystem3/internal.php', [], [])
        );

        self::assertSame(404, $this->statusOf($response));
    }

    public function testAdminAndLocationSelectionRoutesAreRecognizedButUnavailableWithoutServices(): void
    {
        $router = new Router(new FakeAuthorization(true));
        self::assertSame(503, $this->statusOf($router->dispatch(new Request('GET', '/qsystem3/admin/locations', [], []))));
        self::assertSame(503, $this->statusOf($router->dispatch(new Request('POST', '/qsystem3/location/select', [], []))));
        self::assertSame(503, $this->statusOf($router->dispatch(new Request('GET', '/qsystem3/doctor', [], []))));
        self::assertSame(503, $this->statusOf($router->dispatch(new Request('GET', '/qsystem3/doctor/revision', [], []))));
        self::assertSame(503, $this->statusOf($router->dispatch(new Request('GET', '/qsystem3/secretary/revision', [], []))));
        self::assertSame(503, $this->statusOf($router->dispatch(new Request('GET', '/qsystem3/asc', [], []))));
        self::assertSame(503, $this->statusOf($router->dispatch(new Request('GET', '/qsystem3/doctor/asr', ['queue_id' => 1], []))));
        self::assertSame(503, $this->statusOf($router->dispatch(new Request('GET', '/qsystem3/secretary/asr', ['queue_id' => 1], []))));
        self::assertSame(503, $this->statusOf($router->dispatch(new Request('GET', '/qsystem3/asc/procedures', ['q' => 'arthroscopy'], []))));
    }

    private function statusOf(object $response): int
    {
        $reflection = new \ReflectionClass($response);
        $property = $reflection->getProperty('status');
        $property->setAccessible(true);
        return (int)$property->getValue($response);
    }
}

final class FakeAuthorization implements AuthorizationInterface
{
    public function __construct(private readonly bool $allowed)
    {
    }

    public function canAccessStaff(): bool { return $this->allowed; }
    public function canManageProviderQueue(): bool { return $this->allowed; }
    public function canManageSecretaryWorkflow(): bool { return $this->allowed; }
    public function canManageAscWorkflow(): bool { return $this->allowed; }
    public function canViewAuditHistory(): bool { return $this->allowed; }
}
