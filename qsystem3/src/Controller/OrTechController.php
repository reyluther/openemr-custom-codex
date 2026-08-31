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
use QSystem3\Repository\OrStaffNameRepository;
use QSystem3\Repository\OperativeTechniqueTemplateRepository;
use QSystem3\Security\Csrf;
use QSystem3\View\OrTechView;
use QSystem3\Service\ProcedureCaseRateCatalog;

final class OrTechController
{
    public function __construct(private readonly AuthorizationInterface $authorization, private readonly LocationContext $locations, private readonly AsrService $service, private readonly OrTechDocxGenerator $generator, private readonly OrStaffNameRepository $names, private readonly OrTechView $view, private readonly ProcedureCaseRateCatalog $caseRates, private readonly OperativeTechniqueTemplateRepository $techniques)
    {
    }

    public function procedures(Request $request): Response
    {
        if ($request->method !== 'GET') return Response::text('Method not allowed.', 405);
        try {
            if (!$this->authorization->canAccessStaff() || !$this->authorization->canManageAscWorkflow()) throw new \RuntimeException();
            $username = trim((string)($_SESSION['authUser'] ?? ''));
            $location = $username === '' ? null : $this->locations->selected($username, AssignmentRole::ASC_NURSE);
            if ($location === null || (string)$location['location_code'] !== 'dvmc') throw new \RuntimeException();
            return Response::json($this->caseRates->search((string)($request->query['q'] ?? '')));
        } catch (\Throwable) {
            return Response::text('Procedure search is not authorized.', 403);
        }
    }

    public function asc(Request $request): Response
    {
        if (!in_array($request->method, ['GET', 'POST'], true)) return Response::text('Method not allowed.', 405);
        try {
            if (!$this->authorization->canAccessStaff() || !$this->authorization->canManageAscWorkflow()) throw new \RuntimeException();
            $username = trim((string)($_SESSION['authUser'] ?? ''));
            if ($username === '') throw new \RuntimeException();
            $location = $this->locations->selected($username, AssignmentRole::ASC_NURSE);
            $queueId = filter_var($request->method === 'POST' ? ($request->post['queue_id'] ?? null) : ($request->query['queue_id'] ?? null), FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($location === null || (string)$location['location_code'] !== 'dvmc' || $queueId === false) throw new \RuntimeException();
            $record = $this->service->load((int)$queueId, (int)$location['location_id']);
            if ($record === null) return Response::text('OR Tech is available only for a DVMC patient sent to ASC.', 404);
            if ($request->method === 'GET') {
                return Response::html($this->view->form($record, $this->names->names(OrStaffNameRepository::ANESTHESIOLOGIST), $this->names->names(OrStaffNameRepository::OR_STAFF), '/qsystem3/dvmc/asc/or-tech', $this->techniques->all()));
            }
            if (!Csrf::verify($request->post)) return Response::text('Invalid request token.', 403);
            $fields = $this->fields($request->post);
            $this->names->remember(OrStaffNameRepository::ANESTHESIOLOGIST, $fields['anesthesiologist'], $username);
            foreach (['assist', 'scrub', 'circulating'] as $field) $this->names->remember(OrStaffNameRepository::OR_STAFF, $fields[$field], $username);
            return Response::download($this->generator->generate(array_merge($record, $fields)), 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', $this->filename($record, $fields));
        } catch (\Throwable) {
            return Response::text('OR Tech access is not authorized.', 403);
        }
    }

    public function deleteOrStaffName(Request $request): Response
    {
        return $this->deleteSavedName($request, OrStaffNameRepository::OR_STAFF);
    }

    public function deleteAnesthesiologistName(Request $request): Response
    {
        return $this->deleteSavedName($request, OrStaffNameRepository::ANESTHESIOLOGIST);
    }

    private function deleteSavedName(Request $request, string $category): Response
    {
        if ($request->method !== 'POST') return Response::text('Method not allowed.', 405);
        try {
            if (!$this->authorization->canAccessStaff() || !$this->authorization->canManageAscWorkflow()) throw new \RuntimeException();
            if (!Csrf::verify($request->post)) return Response::text('Invalid request token.', 403);
            $username = trim((string)($_SESSION['authUser'] ?? ''));
            $location = $username === '' ? null : $this->locations->selected($username, AssignmentRole::ASC_NURSE);
            if ($location === null || (string)$location['location_code'] !== 'dvmc') throw new \RuntimeException();
            $this->names->delete($category, (string)($request->post['name'] ?? ''));
            return Response::json(['deleted' => true]);
        } catch (\InvalidArgumentException) {
            return Response::text('OR staff name is invalid.', 422);
        } catch (\Throwable) {
            return Response::text('OR staff name deletion is not authorized.', 403);
        }
    }

    public function saveOperativeTechnique(Request $request): Response
    {
        if ($request->method !== 'POST') return Response::text('Method not allowed.', 405);
        try {
            $username = $this->authorizedAscUsername($request);
            $template = $this->techniques->save((string)($request->post['title'] ?? ''), (string)($request->post['technique_text'] ?? ''), $username);
            return Response::json(['template' => $template]);
        } catch (\InvalidArgumentException) {
            return Response::text('Template name and text are required.', 422);
        } catch (\Throwable) {
            return Response::text('Operative technique template access is not authorized.', 403);
        }
    }

    public function deleteOperativeTechnique(Request $request): Response
    {
        if ($request->method !== 'POST') return Response::text('Method not allowed.', 405);
        try {
            $this->authorizedAscUsername($request);
            $id = filter_var($request->post['template_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if ($id === false) throw new \InvalidArgumentException();
            $this->techniques->delete((int)$id);
            return Response::json(['deleted' => true]);
        } catch (\InvalidArgumentException) {
            return Response::text('Operative technique template is invalid.', 422);
        } catch (\Throwable) {
            return Response::text('Operative technique template access is not authorized.', 403);
        }
    }

    private function authorizedAscUsername(Request $request): string
    {
        if (!$this->authorization->canAccessStaff() || !$this->authorization->canManageAscWorkflow()) throw new \RuntimeException();
        if (!Csrf::verify($request->post)) throw new \RuntimeException();
        $username = trim((string)($_SESSION['authUser'] ?? ''));
        $location = $username === '' ? null : $this->locations->selected($username, AssignmentRole::ASC_NURSE);
        if ($location === null || (string)$location['location_code'] !== 'dvmc') throw new \RuntimeException();
        return $username;
    }

    private function fields(array $post): array
    {
        $keys = ['hospital_number','date','patient_name','birthdate','age_sex','civil_status','surgeon','assist','anesthesiologist','scrub','anesthesia_used','circulating','time_started','time_ended','procedure_name','preoperative_diagnosis','postoperative_diagnosis','findings','rvs_code','first_case_rate','second_case_rate','operative_technique','case_type'];
        $long = ['procedure_name','preoperative_diagnosis','postoperative_diagnosis','findings','operative_technique'];
        $result = [];
        foreach ($keys as $key) {
            $value = trim((string)($post[$key] ?? ''));
            if (mb_strlen($value) > (in_array($key, $long, true) ? 2000 : 120)) throw new \InvalidArgumentException();
            $result[$key] = $value;
        }
        if (!in_array($result['case_type'], ['', 'major', 'minor'], true)) throw new \InvalidArgumentException();
        return $result;
    }

    private function filename(array $record, array $fields): string
    {
        $timestamp = strtotime((string)($fields['date'] ?? ''));
        $date = date('m-d-Y', $timestamp === false ? time() : $timestamp);
        $lastName = trim((string)($record['lname'] ?? '')) ?: 'Patient';
        $lastName = preg_replace('/[^\pL\pN_-]+/u', '_', $lastName) ?: 'Patient';
        return $date . '_' . trim($lastName, '_') . '.docx';
    }
}
