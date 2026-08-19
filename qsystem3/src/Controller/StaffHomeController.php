<?php

declare(strict_types=1);

namespace QSystem3\Controller;

use QSystem3\Authorization\AuthorizationInterface;
use QSystem3\Http\Request;
use QSystem3\Http\Response;
use QSystem3\Security\Escaper;

final class StaffHomeController
{
    public function __construct(private readonly AuthorizationInterface $authorization)
    {
    }

    public function index(Request $request): Response
    {
        if (!$this->authorization->canAccessStaff()) {
            return Response::text('qsystem3 staff access is not authorized.', 403);
        }

        $username = Escaper::html((string)($_SESSION['authUser'] ?? 'staff'));
        return Response::html(
            '<!doctype html><html><head><meta charset="utf-8"><title>qsystem3</title></head>' .
            '<body><h1>qsystem3 foundation</h1><p>Authenticated OpenEMR user: ' . $username . '</p>' .
            '<p>Phase 1 contains the domain, security, migration, and test foundation.</p></body></html>'
        );
    }
}
