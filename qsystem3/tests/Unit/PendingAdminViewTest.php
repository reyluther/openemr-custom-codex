<?php
declare(strict_types=1);
namespace QSystem3\Tests\Unit;
use PHPUnit\Framework\TestCase;
use QSystem3\View\PendingAdminView;
final class PendingAdminViewTest extends TestCase
{
    public function testReviewShowsFacilityAndProviderNamesInsteadOfEditableIds():void
    {
        $_SESSION['qsystem3_csrf_private_key']=str_repeat('q',32);
        $html=(new PendingAdminView())->review([
            'id'=>1,'version'=>1,'public_reference'=>'Q3-TEST','possible_duplicate'=>0,
            'location_name'=>'DVMCi Bone and Joint Clinic','provider_fname'=>'Rey Luther','provider_lname'=>'Itchon',
            'registration_payload'=>json_encode(['first_name'=>'Juan','location_id'=>6,'provider_id'=>5],JSON_THROW_ON_ERROR),
        ]);
        self::assertStringContainsString('<dt>Facility</dt><dd>DVMCi Bone and Joint Clinic</dd>',$html);
        self::assertStringContainsString('<dt>Provider</dt><dd>Rey Luther Itchon</dd>',$html);
        self::assertStringNotContainsString('name="location_id"',$html);
        self::assertStringNotContainsString('name="provider_id"',$html);
        unset($_SESSION['qsystem3_csrf_private_key']);
    }
}
