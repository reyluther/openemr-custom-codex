<?php

declare(strict_types=1);

namespace QSystem3\Authorization;

interface AuthorizationInterface
{
    public function canAccessStaff(): bool;

    public function canManageProviderQueue(): bool;

    public function canManageSecretaryWorkflow(): bool;

    public function canManageAscWorkflow(): bool;

    public function canViewAuditHistory(): bool;
}
