<?php

declare(strict_types=1);

namespace QSystem3\Controller;

use QSystem3\Authorization\AuthorizationInterface;
use QSystem3\Domain\AssignmentRole;
use QSystem3\Http\Request;
use QSystem3\Http\Response;
use QSystem3\Repository\AscQueueRepository;
use QSystem3\Service\LocationContext;
use QSystem3\View\AscView;

final class AscController
{
    public function __construct(private readonly AuthorizationInterface $authorization, private readonly LocationContext $locations, private readonly AscQueueRepository $queues, private readonly AscView $view)
    {
    }

    public function dashboard(Request $request): Response
    {
        if ($denied = $this->authorize($request)) return $denied;
        try {
            [$available, $selected] = $this->context();
            if ($selected === null) return Response::html($this->view->noLocation($available), 403);
            return Response::html($this->view->dashboard($this->queues->pending((int)$selected['location_id']), $available, $selected));
        } catch (\Throwable) {
            return Response::text('ASC access is not authorized.', 403);
        }
    }

    public function revision(Request $request): Response
    {
        if ($denied = $this->authorize($request)) return $denied;
        try {
            [, $selected] = $this->context();
            if ($selected === null) throw new \RuntimeException();
            return Response::json(['revision' => $this->queues->revision((int)$selected['location_id'])]);
        } catch (\Throwable) {
            return Response::text('ASC access is not authorized.', 403);
        }
    }

    private function authorize(Request $request): ?Response
    {
        if ($request->method !== 'GET') return Response::text('Method not allowed.', 405);
        if (!$this->authorization->canAccessStaff() || !$this->authorization->canManageSecretaryWorkflow()) return Response::text('ASC access is not authorized.', 403);
        return null;
    }

    private function context(): array
    {
        $username = trim((string)($_SESSION['authUser'] ?? ''));
        if ($username === '') throw new \RuntimeException();
        $available = $this->locations->locations($username, AssignmentRole::ASC_NURSE);
        return [$available, $this->locations->selected($username, AssignmentRole::ASC_NURSE)];
    }
}
