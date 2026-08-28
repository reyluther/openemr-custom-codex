<?php

declare(strict_types=1);

namespace QSystem3\Controller;

use QSystem3\Authorization\AuthorizationInterface;
use QSystem3\Domain\AssignmentRole;
use QSystem3\Http\Request;
use QSystem3\Http\Response;
use QSystem3\Service\AsrService;
use QSystem3\Service\LocationContext;
use QSystem3\Service\OrTechDocxGenerator;

final class OrTechController
{
    public function __construct(private readonly AuthorizationInterface $authorization, private readonly LocationContext $locations, private readonly AsrService $service, private readonly OrTechDocxGenerator $generator)
    {
    }

    public function asc(Request $request): Response
    {
        if ($request->method !== 'GET') return Response::text('Method not allowed.', 405);
        try {
            if (!$this->authorization->canAccessStaff() || !$this->authorization->canManageAscWorkflow()) throw new \RuntimeException();
            $username = trim((string)($_SESSION['authUser'] ?? ''));
            if ($username === '') throw new \RuntimeException();
            $location = $this->locations->selected($username, AssignmentRole::ASC_NURSE);
            $queueId = filter_var($request->query['queue_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($location === null || (string)$location['location_code'] !== 'dvmc' || $queueId === false) throw new \RuntimeException();
            $record = $this->service->load((int)$queueId, (int)$location['location_id']);
            if ($record === null) return Response::text('OR Tech is available only for a DVMC patient sent to ASC.', 404);
            return Response::download($this->generator->generate($record), 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'OR-Tech-PID-' . (int)$record['patient_pid'] . '.docx');
        } catch (\Throwable) {
            return Response::text('OR Tech access is not authorized.', 403);
        }
    }
}
