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
}
