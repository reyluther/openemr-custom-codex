<?php
declare(strict_types=1);
namespace QSystem3\PublicFlow;
final class PatientSession
{
    private const KEY='qsystem3_patient_workflow'; private const TTL=900;
    public function begin(string $language):void{$this->clear();if(session_status()===PHP_SESSION_ACTIVE)session_regenerate_id(true);$_SESSION[self::KEY]=['language'=>Translator::normalize($language),'touched'=>time()];}
    public function start():array{$data=$_SESSION[self::KEY]??[];if(isset($data['touched'])&&time()-(int)$data['touched']>self::TTL)$data=[];$data['touched']=time();$_SESSION[self::KEY]=$data;return$data;}
    public function get(string$key,mixed$default=null):mixed{$this->start();return$_SESSION[self::KEY][$key]??$default;}
    public function set(string$key,mixed$value):void{$this->start();$_SESSION[self::KEY][$key]=$value;}
    public function clear():void{unset($_SESSION[self::KEY]);}
    public function token():string{$token=(string)$this->get('submission_token','');if($token===''){$token=bin2hex(random_bytes(32));$this->set('submission_token',$token);}return$token;}
}
