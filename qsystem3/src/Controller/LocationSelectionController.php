<?php

declare(strict_types=1);

namespace QSystem3\Controller;

use QSystem3\Http\Request;
use QSystem3\Http\Response;
use QSystem3\Security\Csrf;
use QSystem3\Service\LocationContext;

final class LocationSelectionController
{
    public function __construct(private readonly LocationContext $context) {}

    public function select(Request $request): Response
    {
        if (!$request->isPost()) { return Response::text('Method not allowed.', 405); }
        if (!Csrf::verify($request->post)) { return Response::text('Invalid request token.', 403); }
        $username = trim((string)($_SESSION['authUser'] ?? ''));
        $role = trim((string)($request->post['assignment_role'] ?? ''));
        $locationId = filter_var($request->post['location_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        try {
            if ($username === '' || $locationId === false) { throw new \InvalidArgumentException(); }
            $this->context->select($username, $role, (int)$locationId);
            $target = $role === 'secretary' ? '/qsystem3/secretary' : ($role === 'provider' ? '/qsystem3/doctor' : ($role === 'asc_nurse' ? '/qsystem3/asc' : '/qsystem3/'));
            return Response::redirect($target);
        } catch (\Throwable) { return Response::text('Clinic location is not authorized.', 403); }
    }
}
