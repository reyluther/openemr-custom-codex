<?php
declare(strict_types=1);
namespace QSystem3\PublicFlow;
use DateTimeImmutable;
use QSystem3\Contracts\DatabaseAdapterInterface;
use QSystem3\Domain\PriorityClass;
use QSystem3\Infrastructure\Transaction;
use QSystem3\Repository\PublicIntakeRepository;
use QSystem3\Repository\QueueEntryRepository;
use QSystem3\Service\QueueWorkflowService;
final class PublicIntakeService
{
    public function __construct(private readonly DatabaseAdapterInterface$db,private readonly PublicIntakeRepository$intake,private readonly QueueEntryRepository$queues,private readonly QueueWorkflowService$workflow){}
    public function identifyAndCheckIn(string$publicId,string$middle,bool$none,string$dob,string$locationCode,string$lang):string
    {
        $row=$this->intake->identify(trim($publicId),$dob);$locationRow=$this->intake->locationByCode($locationCode);$location=(int)($locationRow['id']??0);$provider=(int)($row['providerID']??0);$this->choice($location,$provider);$expected=$none?'':IntakeValidator::name($middle);$actual=$row?IntakeValidator::name((string)$row['mname']):'invalid-patient';
        if($row===null||!hash_equals(hash('sha256',$actual),hash('sha256',$expected)))throw new \RuntimeException('generic_identification_error');
        $matches=$this->intake->awaiting((int)$row['pid'],$provider,$location);if(count($matches)>1)throw new \RuntimeException('generic_identification_error');if(count($matches)===1){$this->workflow->returnFromLabXray((int)$matches[0]['id'],(int)$matches[0]['version'],0,'patient_kiosk');return'lab_return_success';}
        $priority=PriorityClass::fromPatient((string)$row['DOB'],false,new DateTimeImmutable('today'));$this->workflow->checkIn(['patient_pid'=>(int)$row['pid'],'provider_id'=>$provider,'location_id'=>$location,'priority_class'=>$priority,'priority_weight'=>PriorityClass::DEFAULT_WEIGHTS[$priority],'senior_snapshot'=>$priority===PriorityClass::SENIOR?1:0,'language_code'=>$lang,'display_name_snapshot'=>trim($row['fname'].' '.$row['lname']),'date_of_birth_snapshot'=>$row['DOB'],'actor_type'=>'patient_kiosk']);return'checkin_success';
    }
    public function submitRegistration(array$data,int$location,int$provider,string$lang,string$token):string{$this->choice($location,$provider);$existing=$this->intake->findByToken(hash('sha256',$token));if($existing!==null)return(string)$existing['public_reference'];$reference='Q3-'.strtoupper(bin2hex(random_bytes(8)));return Transaction::run($this->db,fn()=>$this->intake->createPending(['reference'=>$reference,'idempotency_key'=>hash('sha256',$token),'provider_id'=>$provider,'location_id'=>$location,'language'=>$lang,'data'=>$data,'possible_duplicate'=>$this->intake->duplicateLikely($data)]));}
    private function choice(int$l,int$p):void{if(!$this->intake->validChoice($l,$p))throw new \InvalidArgumentException('select_clinic_doctor');}
}
