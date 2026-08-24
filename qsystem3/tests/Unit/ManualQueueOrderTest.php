<?php
declare(strict_types=1);
namespace QSystem3\Tests\Unit;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use QSystem3\Repository\QueueEntryRepository;
use QSystem3\Repository\QueueEventRepository;
use QSystem3\Repository\SchedulerStateRepository;
use QSystem3\Service\SchedulerPersistenceService;
use QSystem3\Tests\Support\FakeDatabaseAdapter;
final class ManualQueueOrderTest extends TestCase
{
    public function testReorderSwapsVisiblePositionsAndWritesEvent():void
    {
        $db=new FakeDatabaseAdapter();$db->allResults=[[['id'=>1,'state'=>'waiting','version'=>2,'manual_position'=>null],['id'=>2,'state'=>'waiting','version'=>4,'manual_position'=>null]]];
        (new QueueEntryRepository($db,new QueueEventRepository($db)))->reorder(2,4,5,6,'up',5);
        $updates=array_values(array_filter($db->queries,static fn(array$q):bool=>str_contains($q['sql'],'SET manual_position=')));
        self::assertSame([1,2,4],$updates[0]['parameters']);
        self::assertSame([2,1,2],$updates[1]['parameters']);
        self::assertTrue((bool)array_filter($db->queries,static fn(array$q):bool=>in_array('queue_reorder',$q['parameters'],true)));
    }

    public function testManualPositionOverridesAutomaticPrioritySelection():void
    {
        $db=new FakeDatabaseAdapter();
        $db->oneResults=[['cursor_position'=>0],null,['id'=>2,'state'=>'waiting','version'=>1],['id'=>2,'state'=>'called','version'=>2]];
        $db->allResults=[[['queue_id'=>2,'state'=>'waiting','version'=>1,'priority_class'=>'standard','enqueued_at'=>'2026-08-24 09:01:00','manual_position'=>1],['queue_id'=>1,'state'=>'waiting','version'=>1,'priority_class'=>'senior','enqueued_at'=>'2026-08-24 09:00:00','manual_position'=>2]]];
        $queues=new QueueEntryRepository($db,new QueueEventRepository($db));
        $called=(new SchedulerPersistenceService($db,$queues,new SchedulerStateRepository($db)))->callNext(5,6,5,new DateTimeImmutable('2026-08-24 10:00:00'),['lab_xray_returned'=>3,'senior'=>2,'standard'=>1],3600);
        self::assertSame(2,$called['id']);
        self::assertTrue((bool)array_filter($db->queries,static fn(array$q):bool=>in_array('manual_order_call',$q['parameters'],true)));
    }

    public function testMigrationAddsPersistentManualPosition():void
    {
        $sql=file_get_contents(dirname(__DIR__,2).'/migrations/008_qsystem3_manual_queue_order.sql');
        self::assertStringContainsString('manual_position',$sql);
        self::assertStringContainsString('idx_qsystem3_manual_queue',$sql);
    }
}
