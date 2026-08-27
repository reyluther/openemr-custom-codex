<?php

declare(strict_types=1);

namespace QSystem3\Tests\Unit;

use PHPUnit\Framework\TestCase;
use QSystem3\Repository\SecretaryQueueRepository;
use QSystem3\Tests\Support\FakeDatabaseAdapter;
use QSystem3\View\SecretaryView;

final class SecretaryQueueRepositoryTest extends TestCase
{
    public function testProviderLocationStateFiltersArePreparedAndResultsBounded(): void
    {
        $db = new FakeDatabaseAdapter();
        $db->allResults[] = [];
        (new SecretaryQueueRepository($db))->queueRows(2, [
            'provider' => '5', 'location' => '2', 'state' => 'waiting', 'priority' => 'senior', 'page' => '3',
        ]);
        self::assertSame([2, 5, 'waiting', 'senior'], $db->queries[0]['parameters']);
        self::assertStringContainsString('LIMIT 50 OFFSET 100', $db->queries[0]['sql']);
        self::assertStringNotContainsString('DELETE', strtoupper($db->queries[0]['sql']));
    }

    public function testEmptyDatabaseCountsAndRowsAreSafe(): void
    {
        $db = new FakeDatabaseAdapter();
        $db->oneResults = [null, ['total' => 0]];
        $db->allResults[] = [];
        $repository = new SecretaryQueueRepository($db);
        self::assertSame(0, $repository->counts(2)['waiting']);
        self::assertSame([], $repository->queueRows(2, []));
    }

    public function testSeniorAndLabReturnIndicatorsRender(): void
    {
        $html = (new SecretaryView())->queues([[
            'patient_pid' => 1, 'display_name_snapshot' => 'Test Patient', 'date_of_birth_snapshot' => '1950-01-01',
            'senior_snapshot' => 1, 'state' => 'lab_xray_returned', 'priority_class' => 'lab_xray_returned',
            'enqueued_at' => '2026-08-19 08:00:00', 'lab_returned_at' => '2026-08-19 09:00:00',
            'provider_fname' => 'Test', 'provider_lname' => 'Doctor', 'location_name' => 'Test Location', 'waiting_minutes' => 60,
        ]], [['id' => 1, 'display_name' => 'Test Location']], [], []);
        self::assertStringContainsString('Senior', $html);
        self::assertStringContainsString('Returned', $html);
    }

    public function testAwaitingLabPatientOffersSecretaryReturnAction():void
    {
        $_SESSION['qsystem3_csrf_private_key']=str_repeat('q',32);
        $html=(new SecretaryView())->queues([[
            'id'=>4,'version'=>2,'patient_pid'=>1,'display_name_snapshot'=>'Test Patient','date_of_birth_snapshot'=>'1980-01-01','senior_snapshot'=>0,
            'state'=>'awaiting_lab_xray','priority_class'=>'standard','enqueued_at'=>'2026-08-19 08:00:00','lab_returned_at'=>null,
            'provider_fname'=>'Rey Luther','provider_lname'=>'Itchon','location_name'=>'DVMC','waiting_minutes'=>60,
        ]],[['id'=>1,'display_name'=>'DVMC']],[],[]);
        self::assertStringContainsString('action="/qsystem3/secretary/return-lab"',$html);
        self::assertStringContainsString('Return to Doctor Queue',$html);
        unset($_SESSION['qsystem3_csrf_private_key']);
    }

    public function testSecretaryPagePollsFacilityRevision():void
    {
        $html=(new SecretaryView())->queues([],[],[],[]);
        self::assertStringContainsString('src="/qsystem3/public/assets/queue-refresh.js"',$html);
        self::assertStringContainsString('data-endpoint="/qsystem3/secretary/revision"',$html);
    }
    public function testSecretaryNavigationPreservesFacilityCode():void
    {
        $view=new SecretaryView();$location=['location_id'=>6,'location_code'=>'dvmc','display_name'=>'DVMC'];$view->setLocationContext([$location],$location);$html=$view->queues([],[$location],[],[]);
        self::assertStringContainsString('href="/qsystem3/dvmc/secretary"',$html);
        self::assertStringContainsString('href="/qsystem3/dvmc/secretary/queues"',$html);
        self::assertStringContainsString('data-endpoint="/qsystem3/dvmc/secretary/revision"',$html);
    }

    public function testSecretaryRevisionScopesQueueAndPendingQueries():void
    {
        $db=new FakeDatabaseAdapter();$db->oneResults=[['total'=>1,'max_version'=>2,'changed'=>'2026-08-27'],['total'=>3,'max_version'=>4,'changed'=>'2026-08-27']];
        $revision=(new SecretaryQueueRepository($db))->revision(6);
        self::assertSame(64,strlen($revision));self::assertSame([6],$db->queries[0]['parameters']);self::assertSame([6],$db->queries[1]['parameters']);
    }
}
