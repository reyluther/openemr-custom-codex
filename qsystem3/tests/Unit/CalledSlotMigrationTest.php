<?php
declare(strict_types=1);
namespace QSystem3\Tests\Unit;
use PHPUnit\Framework\TestCase;
final class CalledSlotMigrationTest extends TestCase
{
    public function testMigrationEnforcesOneCalledSlotAndRollbackIsOwned():void
    {
        $up=file_get_contents(dirname(__DIR__,2).'/migrations/004_qsystem3_called_slot.sql');$down=file_get_contents(dirname(__DIR__,2).'/migrations/004_qsystem3_called_slot_down.sql');
        self::assertStringContainsString("active = 1 AND state = 'called'",$up);self::assertStringContainsString('UNIQUE KEY uq_qsystem3_called_slot',$up);
        self::assertStringContainsString('DROP KEY uq_qsystem3_called_slot',$down);self::assertStringNotContainsString('DROP TABLE',$down);
    }
}
