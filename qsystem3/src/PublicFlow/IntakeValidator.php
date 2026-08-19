<?php
declare(strict_types=1);
namespace QSystem3\PublicFlow;
final class IntakeValidator
{
    public function registration(array$i):array{$limits=['first_name'=>80,'middle_name'=>80,'last_name'=>80,'suffix'=>20,'sex'=>30,'marital_status'=>30,'street'=>120,'barangay'=>120,'city'=>80,'province'=>80,'postal_code'=>20,'phone'=>30,'messenger'=>100];$out=[];foreach($limits as$k=>$max){$v=trim((string)($i[$k]??''));if(mb_strlen($v)>$max)throw new \InvalidArgumentException('validation_error');$out[$k]=$v;}foreach(['first_name','last_name','sex','marital_status','street','city','province','phone']as$k)if($out[$k]==='')throw new \InvalidArgumentException('validation_error');$out['middle_name']=isset($i['no_middle_name'])?'':$out['middle_name'];if($out['middle_name']===''&&!isset($i['no_middle_name']))throw new \InvalidArgumentException('validation_error');$dob=trim((string)($i['dob']??''));$d=\DateTimeImmutable::createFromFormat('!Y-m-d',$dob);if(!$d||$d->format('Y-m-d')!==$dob||$d>new \DateTimeImmutable('today')||$d<new \DateTimeImmutable('-125 years'))throw new \InvalidArgumentException('validation_error');$out['dob']=$dob;$out['postal_code']=preg_replace('/[^A-Za-z0-9 -]/','',$out['postal_code']);$out['phone']=preg_replace('/[^0-9+() -]/','',$out['phone']);return$out;}
    public static function name(string$v):string{$v=preg_replace("/[^\pL\pM .'-]/u",'',trim($v));return mb_strtolower((string)preg_replace('/\s+/u',' ',$v));}
}
