<?php
declare(strict_types=1);
namespace QSystem3\Tests\Unit;
use PHPUnit\Framework\TestCase;
final class PublicSessionIsolationTest extends TestCase
{
    public function testPatientEntryPointUsesDedicatedCookieBeforeOpenEmrBootstrap():void
    {
        $source=file_get_contents(dirname(__DIR__,2).'/public/patient.php');
        $session=strpos($source,"session_name('QSystem3Patient')");
        $globals=strpos($source,"/interface/globals.php");
        self::assertIsInt($session);self::assertIsInt($globals);self::assertLessThan($globals,$session);
        self::assertStringContainsString("'cookie_path'=>'/qsystem3'",$source);
        self::assertStringContainsString("'cookie_httponly'=>true",$source);
    }
}
