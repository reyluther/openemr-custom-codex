<?php

declare(strict_types=1);

namespace QSystem3\Controller;

use QSystem3\Authorization\AuthorizationInterface;
use QSystem3\Http\Request;
use QSystem3\Http\Response;
use QSystem3\Security\Escaper;

final class StaffHomeController
{
    /** @var callable(): int|null */
    private $activeLocationCounter;

    public function __construct(private readonly AuthorizationInterface $authorization, ?callable $activeLocationCounter = null)
    {
        $this->activeLocationCounter = $activeLocationCounter;
    }

    public function index(Request $request): Response
    {
        if (!$this->authorization->canAccessStaff()) {
            return Response::text('qsystem3 staff access is not authorized.', 403);
        }
        if ($this->authorization->canManageAscWorkflow() && !$this->authorization->canManageSecretaryWorkflow() &&
            !$this->authorization->canManageProviderQueue() && !$this->authorization->canViewAuditHistory()) {
            return Response::redirect('/qsystem3/asc');
        }

        $username = Escaper::html((string)($_SESSION['authUser'] ?? 'staff'));
        $administrativeMessage = '';
        if ($this->authorization->canViewAuditHistory() && $this->activeLocationCounter !== null && ($this->activeLocationCounter)() === 0) {
            $administrativeMessage = '<p><strong>No active clinic location configured.</strong> Location setup is required before queue operations begin.</p>';
        }
        return Response::html(
            '<!doctype html><html><head><meta charset="utf-8"><title>qsystem3</title></head>' .
            '<body><h1>qsystem3 foundation</h1><p>Authenticated OpenEMR user: ' . $username . '</p>' .
            $administrativeMessage . ($this->authorization->canManageSecretaryWorkflow() ? '<p><a href="/qsystem3/secretary">Secretary workspace</a></p>' : '') .
            ($this->authorization->canManageAscWorkflow() ? '<p><a href="/qsystem3/asc">ASC nursing dashboard</a></p>' : '') .
            ($this->authorization->canManageProviderQueue() ? '<p><a href="/qsystem3/doctor">Doctor queue</a></p>' : '') .
            ($this->authorization->canViewAuditHistory() ? '<p><a href="/qsystem3/admin/locations">Location and staff administration</a></p>' : '') . '</body></html>'
        );
    }
}
