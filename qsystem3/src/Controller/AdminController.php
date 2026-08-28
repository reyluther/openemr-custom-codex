<?php

declare(strict_types=1);

namespace QSystem3\Controller;

use QSystem3\Authorization\AuthorizationInterface;
use QSystem3\Domain\AssignmentRole;
use QSystem3\Http\Request;
use QSystem3\Http\Response;
use QSystem3\Repository\LocationRepository;
use QSystem3\Repository\UserLocationRepository;
use QSystem3\Security\Csrf;
use QSystem3\Service\LocationAdministrationService;
use QSystem3\Service\OpenEmrStaffEligibility;
use QSystem3\View\AdminView;

final class AdminController
{
    public function __construct(private readonly AuthorizationInterface $authorization, private readonly LocationRepository $locations,
        private readonly UserLocationRepository $assignments, private readonly OpenEmrStaffEligibility $eligibility,
        private readonly LocationAdministrationService $service, private readonly AdminView $view) {}

    public function index(Request $request): Response
    {
        if ($denied = $this->authorize($request, 'GET')) { return $denied; }
        return Response::html($this->view->index($this->locations->all(), $this->assignments->allWithLocations(),
            $this->eligibility->eligible(AssignmentRole::PROVIDER), $this->eligibility->eligible(AssignmentRole::SECRETARY), $this->eligibility->eligible(AssignmentRole::ASC_NURSE), $this->locations->availableOpenEmrFacilities()));
    }

    public function createLocation(Request $request): Response
    {
        if ($denied = $this->authorize($request, 'POST')) { return $denied; }
        try { $this->service->createLocation((int)($request->post['openemr_facility_id'] ?? 0), (string)($request->post['code'] ?? ''),
            $request->post['description'] ?? null, (int)($request->post['display_order'] ?? 100), $this->actor()); return Response::redirect('/qsystem3/admin/locations'); }
        catch (\Throwable $e) { return Response::text($this->safeError($e), 409); }
    }

    public function updateLocation(Request $request): Response
    {
        if ($denied = $this->authorize($request, 'POST')) { return $denied; }
        try { $this->service->updateLocation((int)($request->post['id'] ?? 0), (int)($request->post['version'] ?? 0),
            (string)($request->post['name'] ?? ''), $request->post['description'] ?? null, (int)($request->post['display_order'] ?? 100),
            isset($request->post['active']), $this->actor()); return Response::redirect('/qsystem3/admin/locations'); }
        catch (\Throwable $e) { return Response::text($this->safeError($e), 409); }
    }

    public function assign(Request $request): Response
    {
        if ($denied = $this->authorize($request, 'POST')) { return $denied; }
        try { $this->service->assign((string)($request->post['username'] ?? ''), (int)($request->post['location_id'] ?? 0),
            (string)($request->post['assignment_role'] ?? ''), $this->actor()); return Response::redirect('/qsystem3/admin/locations'); }
        catch (\Throwable $e) { return Response::text($this->safeError($e), 409); }
    }

    public function deactivate(Request $request): Response
    {
        if ($denied = $this->authorize($request, 'POST')) { return $denied; }
        try { $this->service->deactivateAssignment((int)($request->post['id'] ?? 0), (int)($request->post['version'] ?? 0),
            (int)($request->post['location_id'] ?? 0), $this->actor()); return Response::redirect('/qsystem3/admin/locations'); }
        catch (\Throwable $e) { return Response::text($this->safeError($e), 409); }
    }

    private function authorize(Request $request, string $method): ?Response
    {
        if ($request->method !== $method) { return Response::text('Method not allowed.', 405); }
        if (!$this->authorization->canAccessStaff() || !$this->authorization->canViewAuditHistory()) { return Response::text('qsystem3 administration is not authorized.', 403); }
        if ($method === 'POST' && !Csrf::verify($request->post)) { return Response::text('Invalid request token.', 403); }
        return null;
    }

    private function actor(): string { $actor = trim((string)($_SESSION['authUser'] ?? '')); if ($actor === '') { throw new \RuntimeException(); } return $actor; }
    private function safeError(\Throwable $e): string { return $e instanceof \InvalidArgumentException || $e instanceof \QSystem3\Domain\StaleVersionException ? $e->getMessage() : 'Request conflicts with current state.'; }
}
