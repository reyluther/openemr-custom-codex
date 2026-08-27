<?php

declare(strict_types=1);

namespace QSystem3\Controller;

use QSystem3\Authorization\AuthorizationInterface;
use QSystem3\Domain\AssignmentRole;
use QSystem3\Http\Request;
use QSystem3\Http\Response;
use QSystem3\Service\AsrService;
use QSystem3\Service\AsrOdtGenerator;
use QSystem3\Service\LocationContext;
use QSystem3\Service\ProviderQueueScope;

final class AsrController
{
    public function __construct(private readonly AuthorizationInterface $authorization, private readonly LocationContext $locations, private readonly ProviderQueueScope $providerScope, private readonly AsrService $service, private readonly AsrOdtGenerator $generator)
    {
    }

    public function doctor(Request $request): Response
    {
        if ($request->method !== 'GET') return Response::text('Method not allowed.', 405);
        try {
            if (!$this->authorization->canAccessStaff() || !$this->authorization->canManageProviderQueue()) throw new \RuntimeException();
            $username = $this->username();
            $providerId = $this->positive($_SESSION['authUserID'] ?? null);
            $location = $this->locations->selected($username, AssignmentRole::PROVIDER);
            $queueId = $this->positive($request->query['queue_id'] ?? null);
            if ($location === null || (string)$location['location_code'] !== 'dvmc') throw new \RuntimeException();
            $this->providerScope->requireOwnedEntry($username, $providerId, (int)$location['location_id'], $queueId);
            return $this->document($queueId, (int)$location['location_id']);
        } catch (\Throwable) {
            return Response::text('ASR access is not authorized.', 403);
        }
    }

    public function secretary(Request $request): Response
    {
        if ($request->method !== 'GET') return Response::text('Method not allowed.', 405);
        try {
            if (!$this->authorization->canAccessStaff() || !$this->authorization->canManageSecretaryWorkflow()) throw new \RuntimeException();
            $username = $this->username();
            $location = $this->locations->selected($username, AssignmentRole::SECRETARY);
            $queueId = $this->positive($request->query['queue_id'] ?? null);
            if ($location === null || (string)$location['location_code'] !== 'dvmc') throw new \RuntimeException();
            return $this->document($queueId, (int)$location['location_id']);
        } catch (\Throwable) {
            return Response::text('ASR access is not authorized.', 403);
        }
    }

    private function document(int $queueId, int $locationId): Response
    {
        $record = $this->service->load($queueId, $locationId);
        if ($record === null) return Response::text('ASR is available only for a DVMC patient sent to ASC.', 404);
        $document = $this->generator->generate($record);
        return Response::download($document, 'application/vnd.oasis.opendocument.text', 'ASR-PID-' . (int)$record['patient_pid'] . '.odt');
    }

    private function username(): string
    {
        $username = trim((string)($_SESSION['authUser'] ?? ''));
        if ($username === '') throw new \RuntimeException();
        return $username;
    }

    private function positive(mixed $value): int
    {
        $id = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($id === false) throw new \InvalidArgumentException();
        return (int)$id;
    }
}
