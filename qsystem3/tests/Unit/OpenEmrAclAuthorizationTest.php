<?php

declare(strict_types=1);

namespace QSystem3\Tests\Unit;

use PHPUnit\Framework\TestCase;
use QSystem3\Authorization\OpenEmrAclAuthorization;

final class OpenEmrAclAuthorizationTest extends TestCase
{
    protected function tearDown(): void
    {
        unset($_SESSION['authUser']);
    }

    public function testAllowedNativeAclResultIsAllowed(): void
    {
        self::assertTrue($this->authorization(['access' => true])->canAccessStaff());
    }

    public function testDeniedNativeAclResultIsDenied(): void
    {
        self::assertFalse($this->authorization(['access' => false])->canAccessStaff());
    }

    public function testDisabledRuleResultFromNativeEvaluatorIsDenied(): void
    {
        self::assertFalse($this->authorization(['access' => false])->canAccessStaff());
    }

    public function testUnknownPermissionIsDeniedWithoutCallingAcl(): void
    {
        $called = false;
        $authorization = new OpenEmrAclAuthorization(
            static function () use (&$called): bool {
                $called = true;
                return true;
            },
            static fn(): bool => true
        );
        $_SESSION['authUser'] = 'test-user';

        self::assertFalse($authorization->hasPermission('future_module'));
        self::assertFalse($called);
    }

    public function testMissingAuthenticatedUserIsDenied(): void
    {
        self::assertFalse($this->authorization(['access' => true], false)->canAccessStaff());
    }

    public function testInactiveUserIsDeniedWithoutCallingAcl(): void
    {
        $called = false;
        $authorization = new OpenEmrAclAuthorization(
            static function () use (&$called): bool {
                $called = true;
                return true;
            },
            static fn(): bool => false
        );
        $_SESSION['authUser'] = 'inactive-user';

        self::assertFalse($authorization->canAccessStaff());
        self::assertFalse($called);
    }

    public function testAclExceptionFailsClosed(): void
    {
        $authorization = new OpenEmrAclAuthorization(
            static fn(): bool => throw new \RuntimeException('test failure'),
            static fn(): bool => true
        );
        $_SESSION['authUser'] = 'test-user';

        self::assertFalse($authorization->canAccessStaff());
    }

    public function testSecretaryPermissionsAreIsolated(): void
    {
        $authorization = $this->authorization(['access' => true, 'secretary' => true]);
        self::assertTrue($authorization->canAccessStaff());
        self::assertTrue($authorization->canManageSecretaryWorkflow());
        self::assertFalse($authorization->canManageProviderQueue());
        self::assertFalse($authorization->canViewAuditHistory());
    }

    public function testDoctorPermissionsAreIsolated(): void
    {
        $authorization = $this->authorization(['access' => true, 'provider_queue' => true]);
        self::assertTrue($authorization->canAccessStaff());
        self::assertTrue($authorization->canManageProviderQueue());
        self::assertFalse($authorization->canManageSecretaryWorkflow());
        self::assertFalse($authorization->canViewAuditHistory());
    }

    public function testAscPermissionsAreIsolated(): void
    {
        $authorization = $this->authorization(['access' => true, 'asc' => true]);
        self::assertTrue($authorization->canAccessStaff());
        self::assertTrue($authorization->canManageAscWorkflow());
        self::assertFalse($authorization->canManageSecretaryWorkflow());
        self::assertFalse($authorization->canManageProviderQueue());
        self::assertFalse($authorization->canViewAuditHistory());
    }

    public function testAuditorPermissionsAreIsolated(): void
    {
        $authorization = $this->authorization(['access' => true, 'audit' => true]);
        self::assertTrue($authorization->canAccessStaff());
        self::assertTrue($authorization->canViewAuditHistory());
        self::assertFalse($authorization->canManageProviderQueue());
        self::assertFalse($authorization->canManageSecretaryWorkflow());
    }

    public function testGroupInheritanceIsDelegatedOnlyToNativeAclEvaluator(): void
    {
        $calls = [];
        $authorization = new OpenEmrAclAuthorization(
            static function (string $section, string $permission, string $username) use (&$calls): bool {
                $calls[] = [$section, $permission, $username];
                return true;
            },
            static fn(): bool => true
        );
        $_SESSION['authUser'] = 'inherited-user';

        self::assertTrue($authorization->canAccessStaff());
        self::assertSame([['qsystem3', 'access', 'inherited-user']], $calls);
    }

    /** @param array<string, bool> $permissions */
    private function authorization(array $permissions, bool $setSession = true): OpenEmrAclAuthorization
    {
        if ($setSession) {
            $_SESSION['authUser'] = 'test-user';
        }

        return new OpenEmrAclAuthorization(
            static fn(string $section, string $permission, string $username): bool =>
                $section === 'qsystem3' && $username === 'test-user' && ($permissions[$permission] ?? false),
            static fn(string $username): bool => $username === 'test-user'
        );
    }
}
