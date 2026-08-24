<?php
declare(strict_types=1);
namespace QSystem3\Tests\Unit;
use PHPUnit\Framework\TestCase;
final class ShortLocationCodeMigrationTest extends TestCase
{
    public function testMigrationCreatesShortStableCodes():void
    {
        $sql=file_get_contents(dirname(__DIR__,2).'/migrations/007_qsystem3_short_location_codes.sql');
        self::assertStringContainsString("location_code = 'dvmc'",$sql);
        self::assertStringContainsString("location_code = 'smc'",$sql);
    }
}
