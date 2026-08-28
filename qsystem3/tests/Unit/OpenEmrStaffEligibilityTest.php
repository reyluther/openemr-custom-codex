<?php
declare(strict_types=1);
namespace QSystem3\Tests\Unit;
use PHPUnit\Framework\TestCase;
use QSystem3\Service\OpenEmrStaffEligibility;
use QSystem3\Tests\Support\FakeDatabaseAdapter;
final class OpenEmrStaffEligibilityTest extends TestCase
{
    public function testEligibleSecretaryListingUsesOneBoundedGroupQuery():void
    {
        $db=new FakeDatabaseAdapter();$db->allResults=[[['username'=>'jona']]];
        $rows=(new OpenEmrStaffEligibility($db,static fn():bool=>throw new \RuntimeException('ACL loop must not run')))->eligible('secretary');
        self::assertSame('jona',$rows[0]['username']);
        self::assertCount(1,$db->queries);
        self::assertSame(['qsystem_secretaries'],$db->queries[0]['parameters']);
        self::assertStringContainsString('u.authorized=0 AND u.calendar=0',$db->queries[0]['sql']);
    }
    public function testEligibleAscListingUsesDedicatedGroup():void
    {
        $db=new FakeDatabaseAdapter();$db->allResults=[[['username'=>'dvmcasc']]];
        $rows=(new OpenEmrStaffEligibility($db,static fn():bool=>true))->eligible('asc_nurse');
        self::assertSame('dvmcasc',$rows[0]['username']);
        self::assertSame(['qsystem_asc_nurses'],$db->queries[0]['parameters']);
        self::assertStringContainsString('u.authorized=0 AND u.calendar=0',$db->queries[0]['sql']);
    }
}
