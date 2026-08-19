<?php

declare(strict_types=1);

namespace QSystem3\Authorization;

use OpenEMR\Common\Acl\AclMain;

final class OpenEmrAclAuthorization implements AuthorizationInterface
{
    private const ACL_SECTION = 'qsystem3';

    public function canAccessStaff(): bool
    {
        return $this->has('access');
    }

    public function canManageProviderQueue(): bool
    {
        return $this->has('provider_queue');
    }

    public function canManageSecretaryWorkflow(): bool
    {
        return $this->has('secretary');
    }

    public function canViewAuditHistory(): bool
    {
        return $this->has('audit');
    }

    private function has(string $permission): bool
    {
        if (empty($_SESSION['authUser'])) {
            return false;
        }

        try {
            return AclMain::aclCheckCore(self::ACL_SECTION, $permission) === true;
        } catch (\Throwable) {
            // Missing ACL registration must fail closed during rollout.
            return false;
        }
    }
}
