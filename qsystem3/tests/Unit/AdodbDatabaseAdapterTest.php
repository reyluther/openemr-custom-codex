<?php
declare(strict_types=1);
namespace QSystem3\Tests\Unit;
use PHPUnit\Framework\TestCase;
use QSystem3\Infrastructure\AdodbDatabaseAdapter;
final class AdodbDatabaseAdapterTest extends TestCase
{
    public function testInsertIdIsCapturedBeforeAffectedRowsCanChangeDriverState():void
    {
        $connection=new class {private int$id=41;public function Execute(string$sql,array$params):object{return(object)[];}public function GetOne(string$sql):int{return$this->id;}public function Insert_ID():int{return 0;}public function Affected_Rows():int{$this->id=0;return 1;}};
        $adapter=new AdodbDatabaseAdapter($connection);$adapter->execute('INSERT INTO example VALUES (?)',[1]);self::assertSame(41,$adapter->lastInsertId());
    }
}
