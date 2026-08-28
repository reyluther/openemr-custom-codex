<?php

declare(strict_types=1);

namespace QSystem3\Authorization;

use OpenEMR\Gacl\Gacl;

final class OpenEmrAclAuthorization implements AuthorizationInterface
{
    private const ACL_SECTION = 'qsystem3';
    private const PERMISSIONS = [
        'access',
        'provider_queue',
        'secretary',
        'asc',
        'audit',
    ];

    /** @var callable(string, string, string): bool */
    private $aclEvaluator;

    /** @var callable(string): bool */
    private $activeUserEvaluator;

    public function __construct(?callable $aclEvaluator = null, ?callable $activeUserEvaluator = null)
    {
        $this->aclEvaluator = $aclEvaluator ?? static function (string $section, string $permission, string $username): bool {
            static $gacl;
            $gacl ??= new Gacl();
            return $gacl->acl_check($section, $permission, 'users', $username) === true;
        };
        $this->activeUserEvaluator = $activeUserEvaluator ?? static function (string $username): bool {
            $row = sqlQuery('SELECT active FROM users WHERE username = ? LIMIT 1', [$username]);
            return is_array($row) && (int)($row['active'] ?? 0) === 1;
        };
    }

    public function canAccessStaff(): bool
    {
        return $this->hasPermission('access');
    }

    public function canManageProviderQueue(): bool
    {
        return $this->hasPermission('provider_queue');
    }

    public function canManageSecretaryWorkflow(): bool
    {
        return $this->hasPermission('secretary');
    }

    public function canManageAscWorkflow(): bool
    {
        return $this->hasPermission('asc');
    }

    public function canViewAuditHistory(): bool
    {
        return $this->hasPermission('audit');
    }

    public function hasPermission(string $permission): bool
    {
        if (!in_array($permission, self::PERMISSIONS, true)) {
            return false;
        }

        $username = $_SESSION['authUser'] ?? null;
        if (!is_string($username) || trim($username) === '') {
            return false;
        }

        try {
            if (!(bool)($this->activeUserEvaluator)($username)) {
                return false;
            }

            return (bool)($this->aclEvaluator)(self::ACL_SECTION, $permission, $username);
        } catch (\Throwable) {
            return false;
        }
    }
}
