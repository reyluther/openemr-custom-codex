<?php
declare(strict_types=1);
namespace QSystem3\Tests\Unit;
use PHPUnit\Framework\TestCase;
final class MainQsystemButtonTest extends TestCase
{
    public function testProviderButtonOpensDoctorQueueInNewBrowserTab():void
    {
        $main=file_get_contents(dirname(__DIR__,3).'/interface/main/tabs/main.php');
        $template=file_get_contents(dirname(__DIR__,3).'/interface/main/tabs/templates/user_data_template.php');
        self::assertStringContainsString("acl_check('qsystem3', 'provider_queue'",$main);
        self::assertStringContainsString("acl_check('qsystem3', 'secretary'",$main);
        self::assertStringContainsString("'/qsystem3/' . rawurlencode(\$qsystemLocation['location_code']) . '/secretary'",$main);
        self::assertStringContainsString("'/qsystem3/' . rawurlencode(\$qsystemLocation['location_code']) . '/doctor'",$main);
        self::assertStringContainsString('href="<?php echo attr($qsystemUrl); ?>"',$template);
        self::assertStringContainsString('target="_blank"',$template);
        self::assertStringContainsString('rel="noopener"',$template);
    }

    public function testDoctorRewritePrecedesGenericFacilityPatientRewrite():void
    {
        $rules=file_get_contents(dirname(__DIR__,2).'/.htaccess');
        self::assertLessThan(strpos($rules,'RewriteRule ^[a-z0-9-]+(?:/'),strpos($rules,'RewriteRule ^doctor'));
    }
}
