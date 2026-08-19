<?php

declare(strict_types=1);

namespace QSystem3\Http;

use QSystem3\Authorization\AuthorizationInterface;
use QSystem3\Controller\StaffHomeController;

final class Router
{
    public function __construct(private readonly AuthorizationInterface $authorization)
    {
    }

    public function dispatch(Request $request): Response
    {
        $controller = new StaffHomeController($this->authorization);

        if (in_array($request->path, ['/qsystem3/', '/qsystem3/index.php', '/qsystem3/public/index.php'], true)) {
            return $controller->index($request);
        }

        return Response::text('qsystem3 route not found.', 404);
    }
}
