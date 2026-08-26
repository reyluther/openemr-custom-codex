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
use QSystem3\Service\LocationContext;
use QSystem3\Domain\AssignmentRole;
use QSystem3\View\SecretaryView;
use QSystem3\Security\Csrf;
use QSystem3\Service\QueueWorkflowService;

final class SecretaryController
{
    public function __construct(
        private readonly AuthorizationInterface $authorization,
        private readonly SecretaryQueueRepository $queues,
        private readonly PatientSearchService $patientSearch,
        private readonly PatientSummaryService $patientSummary,
        private readonly PatientAccessAuditRepository $audit,
        private readonly SecretaryView $view,
        private readonly LocationContext $locationContext,
        private readonly ?QueueWorkflowService $workflow = null,
    ) {
    }

    public function returnLab(Request$request):Response
    {
        if($denied=$this->authorize($request,'POST'))return$denied;
        if(!Csrf::verify($request->post))return Response::text('Invalid request token.',403);
        try{[$actorId]=$this->actor();[,$location]=$this->location();if($location===null||$this->workflow===null)throw new \RuntimeException();$queueId=$this->positive($request->post['queue_id']??null);$version=$this->positive($request->post['version']??null);$row=$this->queues->awaitingLabEntry($queueId,(int)$location['location_id']);if($row===null||$version!==(int)$row['version'])throw new \QSystem3\Domain\StaleVersionException();$this->workflow->returnFromLabXray($queueId,$version,$actorId,'secretary');return Response::redirect('/qsystem3/secretary?message='.rawurlencode('Patient returned to the doctor queue.'));}catch(\Throwable){return Response::text('The Lab/X-ray return could not be completed safely.',409);}
    }

    public function revision(Request$request):Response
    {
        if($denied=$this->authorize($request))return$denied;try{[,$location]=$this->location();if($location===null)throw new \RuntimeException();return Response::json(['revision'=>$this->queues->revision((int)$location['location_id'])]);}catch(\Throwable){return Response::text('Secretary queue access is not authorized.',403);}
    }

    public function dashboard(Request $request): Response
    {
        if ($denied = $this->authorize($request)) {
            return $denied;
        }
        [$locations, $location] = $this->location();
        $this->view->setLocationContext($locations, $location);
        return Response::html($this->view->dashboard(
            $location === null ? $this->emptyCounts() : $this->queues->counts((int)$location['location_id']),
            $location === null ? [] : $this->queues->queueRows((int)$location['location_id'], []),
            $locations
        ));
    }

    public function queues(Request $request): Response
    {
        if ($denied = $this->authorize($request)) {
            return $denied;
        }
        try {
            [$locations, $location] = $this->location();
            $this->view->setLocationContext($locations, $location);
            $rows = $location === null ? [] : $this->queues->queueRows((int)$location['location_id'], $request->query);
            return Response::html($this->view->queues($rows, $locations, $location === null ? [] : $this->queues->queueProviders((int)$location['location_id']), $request->query));
        } catch (InvalidArgumentException $exception) {
            return Response::html($this->view->error('Invalid queue filter', $exception->getMessage()), 400);
        }
    }

    public function pending(Request $request): Response
    {
        if ($denied = $this->authorize($request)) {
            return $denied;
        }
        [$locations, $location] = $this->location();
        $this->view->setLocationContext($locations, $location);
        return Response::html($this->view->pending($location === null ? [] : $this->queues->pendingRows((int)$location['location_id']), $location !== null));
    }

    public function patients(Request $request): Response
    {
        if ($denied = $this->authorize($request)) {
            return $denied;
        }
        [$locations, $location] = $this->location();
        $this->view->setLocationContext($locations, $location);
        if ($location === null) { return Response::html($this->view->error('No clinic location assigned', 'Select an assigned clinic or ask an administrator for access.'), 403); }
        if (!$this->hasPatientCriteria($request->query)) {
            return Response::html($this->view->patientSearch([], $request->query));
        }
        try {
            $results = $this->patientSearch->search($request->query);
            [$actorId, $username] = $this->actor();
            $this->audit->append(null, $actorId, $username, (int)$location['location_id'], 'patient_search', 'secretary_patient_search', [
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
        [$locations, $location] = $this->location();
        $this->view->setLocationContext($locations, $location);
        if ($location === null) { return Response::text('Clinic location access is not authorized.', 403); }
        $pid = filter_var($request->query['pid'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($pid === false) {
            return Response::text('Patient summary not found.', 404);
        }
        try {
            $summary = $this->patientSummary->find((int)$pid, (int)$location['location_id']);
            if ($summary === null) {
                return Response::text('Patient summary not found.', 404);
            }
            [$actorId, $username] = $this->actor();
            $this->audit->append((int)$pid, $actorId, $username, (int)$location['location_id'], 'patient_summary_view', 'secretary_patient_summary', [
                'queue_context_present' => $summary['queue'] !== null,
            ]);
            return Response::html($this->view->patientSummary($summary));
        } catch (\Throwable) {
            return Response::html($this->view->error('Summary unavailable', 'The audited patient summary could not be opened safely.'), 503);
        }
    }

    private function authorize(Request $request,string$method='GET'): ?Response
    {
        if ($request->method !== $method) {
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

    private function positive(mixed$value):int{$id=filter_var($value,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if($id===false)throw new InvalidArgumentException();return(int)$id;}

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

    private function location(): array
    {
        [, $username] = $this->actor();
        $locations = $this->locationContext->locations($username, AssignmentRole::SECRETARY);
        return [$locations, $this->locationContext->selected($username, AssignmentRole::SECRETARY)];
    }

    private function emptyCounts(): array
    {
        return array_fill_keys(['waiting', 'called', 'no_response', 'awaiting_lab_xray', 'lab_xray_returned', 'pending', 'completed_today'], 0);
    }
}
