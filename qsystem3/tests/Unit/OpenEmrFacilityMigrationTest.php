<?php
declare(strict_types=1);
namespace QSystem3\Tests\Unit;
use PHPUnit\Framework\TestCase;
final class OpenEmrFacilityMigrationTest extends TestCase
{
    public function testMigrationMapsCanonicalFacilitiesWithoutCrossSchemaForeignKey():void
    {
        $sql=file_get_contents(dirname(__DIR__,2).'/migrations/006_qsystem3_openemr_facilities.sql');
        self::assertStringContainsString('openemr_facility_id',$sql);
        self::assertStringContainsString("openemr_facility_id = 3",$sql);
        self::assertStringContainsString("openemr_facility_id = 4",$sql);
        self::assertStringContainsString('santiago-medical-city',$sql);
        self::assertStringNotContainsString('REFERENCES facility',$sql);
    }

    public function testAvailableFacilityQueryUsesPreparedParameter():void
    {
        $db=new \QSystem3\Tests\Support\FakeDatabaseAdapter();$db->allResults=[[]];
        (new \QSystem3\Repository\LocationRepository($db))->availableOpenEmrFacilities();
        self::assertSame([1],$db->queries[0]['parameters']);
    }
}
