<?php

declare(strict_types=1);

namespace QSystem3\Controller;

use InvalidArgumentException;
use QSystem3\Authorization\AuthorizationInterface;
use QSystem3\Http\Request;
use QSystem3\Http\Response;
use QSystem3\Repository\PatientAccessAuditRepository;
use QSystem3\Repository\SecretaryQueueRepository;
use QSystem3\Service\PatientSearchService;
use QSystem3\Service\PatientSummaryService;
use QSystem3\View\SecretaryView;

final class SecretaryController
{
    public function __construct(
        private readonly AuthorizationInterface $authorization,
        private readonly SecretaryQueueRepository $queues,
        private readonly PatientSearchService $patientSearch,
        private readonly PatientSummaryService $patientSummary,
        private readonly PatientAccessAuditRepository $audit,
        private readonly SecretaryView $view,
    ) {
    }

    public function dashboard(Request $request): Response
    {
        if ($denied = $this->authorize($request)) {
            return $denied;
        }
        $locations = $this->queues->activeLocations();
        return Response::html($this->view->dashboard(
            $this->queues->counts(),
            $locations === [] ? [] : $this->queues->queueRows([]),
            $locations
        ));
    }

    public function queues(Request $request): Response
    {
        if ($denied = $this->authorize($request)) {
            return $denied;
        }
        try {
            $locations = $this->queues->activeLocations();
            $rows = $locations === [] ? [] : $this->queues->queueRows($request->query);
            return Response::html($this->view->queues($rows, $locations, $this->queues->queueProviders(), $request->query));
        } catch (InvalidArgumentException $exception) {
            return Response::html($this->view->error('Invalid queue filter', $exception->getMessage()), 400);
        }
    }

    public function pending(Request $request): Response
    {
        if ($denied = $this->authorize($request)) {
            return $denied;
        }
        $locations = $this->queues->activeLocations();
        return Response::html($this->view->pending($locations === [] ? [] : $this->queues->pendingRows(), $locations !== []));
    }

    public function patients(Request $request): Response
    {
        if ($denied = $this->authorize($request)) {
            return $denied;
        }
        if (!$this->hasPatientCriteria($request->query)) {
            return Response::html($this->view->patientSearch([], $request->query));
        }
        try {
            $results = $this->patientSearch->search($request->query);
            [$actorId, $username] = $this->actor();
            $this->audit->append(null, $actorId, $username, 'patient_search', 'secretary_patient_search', [
                'result_count' => count($results),
                'filter_count' => $this->patientSearch->filterCount($request->query),
            ]);
            $message = $results === [] ? 'No matching patients were found.' : null;
            return Response::html($this->view->patientSearch($results, $request->query, $message));
        } catch (InvalidArgumentException $exception) {
            return Response::html($this->view->patientSearch([], $request->query, $exception->getMessage()), 400);
        } catch (\Throwable) {
            return Response::html($this->view->error('Search unavailable', 'The audited patient search could not be completed safely.'), 503);
        }
    }

    public function patientSummary(Request $request): Response
    {
        if ($denied = $this->authorize($request)) {
            return $denied;
        }
        $pid = filter_var($request->query['pid'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($pid === false) {
            return Response::text('Patient summary not found.', 404);
        }
        try {
            $summary = $this->patientSummary->find((int)$pid);
            if ($summary === null) {
                return Response::text('Patient summary not found.', 404);
            }
            [$actorId, $username] = $this->actor();
            $this->audit->append((int)$pid, $actorId, $username, 'patient_summary_view', 'secretary_patient_summary', [
                'queue_context_present' => $summary['queue'] !== null,
            ]);
            return Response::html($this->view->patientSummary($summary));
        } catch (\Throwable) {
            return Response::html($this->view->error('Summary unavailable', 'The audited patient summary could not be opened safely.'), 503);
        }
    }

    private function authorize(Request $request): ?Response
    {
        if ($request->method !== 'GET') {
            return Response::text('Method not allowed.', 405);
        }
        if (!$this->authorization->canAccessStaff() || !$this->authorization->canManageSecretaryWorkflow()) {
            return Response::text('qsystem3 secretary access is not authorized.', 403);
        }
        try {
            $this->actor();
        } catch (\Throwable) {
            return Response::text('qsystem3 secretary access is not authorized.', 403);
        }
        return null;
    }

    /** @return array{0: int, 1: string} */
    private function actor(): array
    {
        $id = filter_var($_SESSION['authUserID'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $username = $_SESSION['authUser'] ?? null;
        if ($id === false || !is_string($username) || trim($username) === '') {
            throw new \RuntimeException('Missing authenticated actor.');
        }
        return [(int)$id, $username];
    }

    private function hasPatientCriteria(array $query): bool
    {
        foreach (['pid', 'first_name', 'middle_name', 'last_name', 'dob'] as $key) {
            if (trim((string)($query[$key] ?? '')) !== '') {
                return true;
            }
        }
        return false;
    }
}
