<?php
declare(strict_types=1);
namespace QSystem3\Service;
use OpenEMR\Services\PatientService;use QSystem3\Contracts\PatientCreatorInterface;
final class OpenEmrPatientCreator implements PatientCreatorInterface
{
    public function create(array$d):int{$result=(new PatientService())->insert(['fname'=>$d['first_name'],'mname'=>$d['middle_name'],'lname'=>$d['last_name'],'suffix'=>$d['suffix'],'DOB'=>$d['dob'],'sex'=>$d['sex'],'status'=>$d['marital_status'],'street'=>$d['street'],'street_line_2'=>$d['barangay'],'city'=>$d['city'],'state'=>$d['province'],'postal_code'=>$d['postal_code'],'phone_cell'=>$d['phone'],'providerID'=>$d['provider_id']]);$row=$result->getFirstDataResult();if(!$result->isValid()||$result->hasInternalErrors()||!is_array($row)||(int)($row['pid']??0)<1)throw new \RuntimeException('OpenEMR patient creation failed validation.');return(int)$row['pid'];}
}
