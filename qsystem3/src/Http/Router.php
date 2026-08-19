<?php

declare(strict_types=1);

namespace QSystem3\Http;

use QSystem3\Authorization\AuthorizationInterface;
use QSystem3\Controller\StaffHomeController;
use QSystem3\Controller\SecretaryController;

final class Router
{
    public function __construct(
        private readonly AuthorizationInterface $authorization,
        private readonly ?SecretaryController $secretary = null,
        private readonly ?StaffHomeController $staffHome = null,
    ) {
    }

    public function dispatch(Request $request): Response
    {
        $controller = $this->staffHome ?? new StaffHomeController($this->authorization);

        if (in_array($request->path, ['/qsystem3/', '/qsystem3/index.php', '/qsystem3/public/index.php'], true)) {
            return $controller->index($request);
        }

        $secretaryRoutes = [
            '/qsystem3/secretary' => 'dashboard',
            '/qsystem3/secretary/' => 'dashboard',
            '/qsystem3/secretary/queues' => 'queues',
            '/qsystem3/secretary/pending' => 'pending',
            '/qsystem3/secretary/patients' => 'patients',
            '/qsystem3/secretary/patient-summary' => 'patientSummary',
        ];
        if (isset($secretaryRoutes[$request->path])) {
            if ($this->secretary === null) {
                return Response::text('qsystem3 secretary service is unavailable.', 503);
            }
            return $this->secretary->{$secretaryRoutes[$request->path]}($request);
        }

        return Response::text('qsystem3 route not found.', 404);
    }
}
