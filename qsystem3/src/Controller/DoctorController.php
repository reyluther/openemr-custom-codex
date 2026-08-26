<?php

declare(strict_types=1);

namespace QSystem3\Controller;

use DateTimeImmutable;
use QSystem3\Authorization\AuthorizationInterface;
use QSystem3\Domain\AssignmentRole;
use QSystem3\Domain\PriorityClass;
use QSystem3\Http\Request;
use QSystem3\Http\Response;
use QSystem3\Repository\DoctorQueueRepository;
use QSystem3\Security\Csrf;
use QSystem3\Service\LocationContext;
use QSystem3\Service\ProviderQueueScope;
use QSystem3\Service\QueueWorkflowService;
use QSystem3\Service\SchedulerPersistenceService;
use QSystem3\View\DoctorView;

final class DoctorController
{
    public function __construct(private readonly AuthorizationInterface $authorization, private readonly LocationContext $locations,
        private readonly ProviderQueueScope $scope, private readonly DoctorQueueRepository $queues,
        private readonly SchedulerPersistenceService $scheduler, private readonly QueueWorkflowService $workflow, private readonly DoctorView $view) {}

    public function dashboard(Request $request): Response
    {
        if($r=$this->authorize($request,'GET'))return $r; try { [$u,$pid,$ls,$l]=$this->context(); if($l===null)return Response::html($this->view->noLocation($ls),403); $this->scope->requireProvider($u,$pid,(int)$l['location_id']);
            return Response::html($this->view->dashboard($this->queues->dashboard($pid,(int)$l['location_id']),$this->queues->current($pid,(int)$l['location_id']),
                $this->queues->section($pid,(int)$l['location_id'],['waiting','lab_xray_returned']),$this->queues->section($pid,(int)$l['location_id'],['no_response']),
                $this->queues->section($pid,(int)$l['location_id'],['awaiting_lab_xray']),$this->queues->section($pid,(int)$l['location_id'],['completed'],10),
                $this->queues->section($pid,(int)$l['location_id'],['sent_to_asc'],10),$ls,$l,$this->authorization->canViewAuditHistory()));
        } catch(\Throwable){return Response::text('Provider queue access is not authorized.',403);}
    }

    public function history(Request $request): Response
    {
        if($r=$this->authorize($request,'GET'))return $r; try{[$u,$pid,$ls,$l]=$this->context();if($l===null)return Response::html($this->view->noLocation($ls),403);$this->scope->requireProvider($u,$pid,(int)$l['location_id']);return Response::html($this->view->history($this->queues->history($pid,(int)$l['location_id'],$request->query),$request->query,$ls,$l,$this->authorization->canViewAuditHistory()));}catch(\InvalidArgumentException $e){return Response::text($e->getMessage(),400);}catch(\Throwable){return Response::text('Provider history access is not authorized.',403);}
    }

    public function revision(Request$request):Response
    {
        if($r=$this->authorize($request,'GET'))return$r;try{[$u,$pid,,$location]=$this->context();if($location===null)throw new \RuntimeException();$this->scope->requireProvider($u,$pid,(int)$location['location_id']);return Response::json(['revision'=>$this->queues->revision($pid,(int)$location['location_id'])]);}catch(\Throwable){return Response::text('Provider queue access is not authorized.',403);}
    }

    public function callNext(Request $request): Response
    {
        if($r=$this->authorize($request,'POST'))return $r; try{[$u,$pid,,$l]=$this->context();if($l===null)throw new \RuntimeException();$this->scope->requireProvider($u,$pid,(int)$l['location_id']);$called=$this->scheduler->callNext($pid,(int)$l['location_id'],$pid,new DateTimeImmutable(),PriorityClass::DEFAULT_WEIGHTS,3600);return $this->back($called===null?'No callable patient is available.':'Next patient called.');}catch(\Throwable $e){return $this->actionError($e);}
    }

    public function noResponse(Request $r): Response { return $this->entryAction($r,fn($id,$v,$pid,$row)=>$this->workflow->noResponse($id,$v,$pid)); }
    public function requeue(Request $r): Response { return $this->entryAction($r,fn($id,$v,$pid,$row)=>$this->workflow->requeueAfterNoResponse($id,$v,$pid)); }
    public function reorder(Request $r): Response { return $this->entryAction($r,fn($id,$v,$pid,$row)=>$this->workflow->reorder($id,$v,$pid,(int)$row['location_id'],(string)($r->post['direction']??''),$pid)); }
    public function complete(Request $r): Response { return $this->entryAction($r,fn($id,$v,$pid,$row)=>$this->workflow->complete($id,(string)$row['state'],$v,$pid)); }
    public function sendLab(Request $r): Response { return $this->entryAction($r,fn($id,$v,$pid,$row)=>$this->workflow->sendToLabXray($id,(string)$row['state'],$v,$pid,(string)($r->post['category']??''),trim((string)($r->post['label']??''))?:null)); }
    public function sendAsc(Request $r): Response { return $this->entryAction($r,fn($id,$v,$pid,$row)=>$this->workflow->sendToAsc($id,(string)$row['state'],$v,$pid,(string)($r->post['procedure_name']??''),$r->post['notes']??null)); }

    public function patientRecord(Request $request): Response
    {
        if($r=$this->authorize($request,'GET'))return $r;try{[$u,$pid,,$l]=$this->context();$id=$this->positive($request->query['queue_id']??null);if($l===null)throw new \RuntimeException();$entry=$this->scope->requireOwnedEntry($u,$pid,(int)$l['location_id'],$id);return Response::redirect('/interface/patient_file/summary/demographics.php?set_pid='.(int)$entry['patient_pid']);}catch(\Throwable){return Response::text('Patient record access is not authorized.',403);}
    }

    private function entryAction(Request $request, callable $action): Response
    {
        if($r=$this->authorize($request,'POST'))return $r;try{[$u,$pid,,$l]=$this->context();$id=$this->positive($request->post['queue_id']??null);$version=$this->positive($request->post['version']??null);if($l===null)throw new \RuntimeException();$row=$this->scope->requireOwnedEntry($u,$pid,(int)$l['location_id'],$id);if((int)$row['version']!==$version)throw new \QSystem3\Domain\StaleVersionException();$action($id,$version,$pid,$row);return $this->back('Queue action completed.');}catch(\Throwable $e){return $this->actionError($e);}
    }

    private function authorize(Request $r,string $method):?Response {if($r->method!==$method)return Response::text('Method not allowed.',405);if(!$this->authorization->canAccessStaff()||!$this->authorization->canManageProviderQueue())return Response::text('Provider queue access is not authorized.',403);if($method==='POST'&&!Csrf::verify($r->post))return Response::text('Invalid request token.',403);return null;}
    private function context():array{$u=trim((string)($_SESSION['authUser']??''));$pid=$this->positive($_SESSION['authUserID']??null);if($u==='')throw new \RuntimeException();$ls=$this->locations->locations($u,AssignmentRole::PROVIDER);return[$u,$pid,$ls,$this->locations->selected($u,AssignmentRole::PROVIDER)];}
    private function positive(mixed $v):int{$i=filter_var($v,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);if($i===false)throw new \InvalidArgumentException('Invalid queue request.');return(int)$i;}
    private function back(string $m):Response{return Response::redirect('/qsystem3/doctor?message='.rawurlencode($m));}
    private function actionError(\Throwable $e):Response{$message=match(true){$e instanceof \QSystem3\Domain\StaleVersionException=>'This queue entry changed. Refresh and try again.',$e instanceof \QSystem3\Domain\InvalidQueueTransitionException=>'That action is no longer valid for this patient.',$e instanceof \QSystem3\Domain\ConflictException=>$e->getMessage(),$e instanceof \InvalidArgumentException=>$e->getMessage(),default=>'The queue action could not be completed safely.'};return Response::text($message,409);}
}
