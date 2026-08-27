<?php
declare(strict_types=1);
namespace QSystem3\Tests\Unit;
use PHPUnit\Framework\TestCase;
use QSystem3\View\DoctorView;

final class DoctorInterfaceTest extends TestCase
{
    protected function setUp():void { $_SESSION['csrf_private_key']=str_repeat('t',32); }
    protected function tearDown():void { unset($_SESSION['csrf_private_key']); }
    public function testOutputIsEscapedAndActionsAreSemanticWithoutPrompt():void
    {
        $row=['id'=>4,'patient_pid'=>9,'display_name_snapshot'=>'<script>private</script>','date_of_birth_snapshot'=>null,'senior_snapshot'=>1,'state'=>'called','priority_class'=>'senior','enqueued_at'=>'2026-08-19 08:00:00','lab_returned_at'=>null,'call_attempt_count'=>1,'version'=>2,'waiting_minutes'=>5];
        $html=(new DoctorView())->dashboard(['called'=>1],$row,[],[],[],[],[],[['location_id'=>2,'display_name'=>'Clinic']],['location_id'=>2,'display_name'=>'Clinic']);
        self::assertStringNotContainsString('<script>', $html);self::assertStringContainsString('&lt;script&gt;', $html);
        self::assertStringContainsString('method="post" action="/qsystem3/doctor/complete"',$html);
        self::assertStringNotContainsString('Confirm completion',$html);
        self::assertStringContainsString('Open Patient Record',$html);self::assertStringNotContainsString('prompt(',$html);
        self::assertStringNotContainsString('phone',$html);self::assertStringNotContainsString('address',$html);
    }

    public function testHistoryContainsNoMutationControls():void
    {
        $html=(new DoctorView())->history([],[],[['location_id'=>2,'display_name'=>'Clinic']],['location_id'=>2,'display_name'=>'Clinic']);
        self::assertStringNotContainsString('/doctor/complete',$html);self::assertStringNotContainsString('/doctor/send-lab',$html);
    }

    public function testAdminLinkIsPermissionControlledAndOpensInNewTab():void
    {
        $view=new DoctorView();$locations=[['location_id'=>2,'display_name'=>'Clinic']];
        $allowed=$view->dashboard([],null,[],[],[],[],[],$locations,$locations[0],true);
        self::assertStringContainsString('href="/qsystem3/admin/locations"',$allowed);
        self::assertStringContainsString('target="_blank"',$allowed);
        self::assertStringNotContainsString('href="/qsystem3/admin/locations"',$view->dashboard([],null,[],[],[],[],[],$locations,$locations[0],false));
    }

    public function testDoctorPagePollsScopedRevisionWithoutBlindRefresh():void
    {
        $locations=[['location_id'=>2,'display_name'=>'Clinic']];$html=(new DoctorView())->dashboard([],null,[],[],[],[],[],$locations,$locations[0]);
        self::assertStringContainsString('src="/qsystem3/public/assets/queue-refresh.js"',$html);
        self::assertStringContainsString('data-endpoint="/qsystem3/doctor/revision"',$html);
        $script=file_get_contents(dirname(__DIR__,2).'/public/assets/queue-refresh.js');self::assertStringContainsString('setInterval(poll, 3000)',$script);self::assertStringContainsString("document.querySelector('details[open]')",$script);
    }
    public function testDoctorNavigationPreservesFacilityCode():void
    {
        $location=['location_id'=>2,'location_code'=>'dvmc','display_name'=>'Clinic'];$html=(new DoctorView())->dashboard([],null,[],[],[],[],[],[$location],$location);
        self::assertStringContainsString('href="/qsystem3/dvmc/doctor"',$html);
        self::assertStringContainsString('href="/qsystem3/dvmc/doctor/history"',$html);
        self::assertStringContainsString('data-endpoint="/qsystem3/dvmc/doctor/revision"',$html);
    }

    public function testWaitingQueueOffersBoundedManualReorderControls():void
    {
        $row=fn(int$id,string$name):array=>['id'=>$id,'patient_pid'=>$id,'display_name_snapshot'=>$name,'date_of_birth_snapshot'=>null,'senior_snapshot'=>0,'state'=>'waiting','priority_class'=>'standard','enqueued_at'=>'2026-08-19 08:00:00','lab_returned_at'=>null,'call_attempt_count'=>0,'version'=>1,'waiting_minutes'=>5];
        $html=(new DoctorView())->dashboard([],null,[$row(1,'First'),$row(2,'Second')],[],[],[],[],[['location_id'=>2,'display_name'=>'Clinic']],['location_id'=>2,'display_name'=>'Clinic']);
        self::assertSame(2,substr_count($html,'action="/qsystem3/doctor/reorder"'));
        self::assertStringContainsString('value="down"',$html);
        self::assertStringContainsString('value="up"',$html);
    }
}
