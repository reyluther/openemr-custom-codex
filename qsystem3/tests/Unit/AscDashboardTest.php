<?php

declare(strict_types=1);

namespace QSystem3\Tests\Unit;

use PHPUnit\Framework\TestCase;
use QSystem3\Repository\AscQueueRepository;
use QSystem3\Tests\Support\FakeDatabaseAdapter;
use QSystem3\View\AscView;

final class AscDashboardTest extends TestCase
{
    public function testQueueReadsExactDoctorProcedureAndNotesForLocation(): void
    {
        $db = new FakeDatabaseAdapter();
        $db->allResults = [[['procedure_name' => 'Knee arthroscopy', 'notes' => 'Latex allergy']]];
        $rows = (new AscQueueRepository($db))->pending(6);
        self::assertSame('Knee arthroscopy', $rows[0]['procedure_name']);
        self::assertSame('Latex allergy', $rows[0]['notes']);
        self::assertSame([6], $db->queries[0]['parameters']);
        self::assertStringContainsString("q.state = 'sent_to_asc'", $db->queries[0]['sql']);
        self::assertStringContainsString("a.state = 'pending'", $db->queries[0]['sql']);
    }

    public function testViewShowsProcedureAndSpecialInstructions(): void
    {
        $patient = ['queue_id' => 91, 'patient_pid' => 3005, 'display_name_snapshot' => 'Test Patient', 'procedure_name' => 'Knee arthroscopy', 'notes' => 'Latex allergy', 'transferred_at' => '2026-08-27 10:00:00', 'provider_fname' => 'Rey', 'provider_lname' => 'Itchon'];
        $location = ['location_id' => 6, 'location_code' => 'dvmc', 'display_name' => 'DVMC Bone and Joints'];
        $html = (new AscView())->dashboard([$patient], [$location], $location);
        self::assertStringContainsString('Knee arthroscopy', $html);
        self::assertStringContainsString('Special Instructions', $html);
        self::assertStringContainsString('Latex allergy', $html);
        self::assertStringContainsString('/qsystem3/dvmc/asc/revision', $html);
        self::assertStringContainsString('/qsystem3/dvmc/asc/or-tech?queue_id=91', $html);
        self::assertStringContainsString('Print OR Tech', $html);
        self::assertStringContainsString('target="_blank"', $html);
        $smc = ['location_id' => 7, 'location_code' => 'smc', 'display_name' => 'SMC'];
        self::assertStringNotContainsString('Print OR Tech', (new AscView())->dashboard([$patient], [$smc], $smc));
    }

    public function testViewEscapesClinicalDisplayFields(): void
    {
        $patient = ['queue_id' => 1, 'patient_pid' => 1, 'display_name_snapshot' => '<script>name</script>', 'procedure_name' => '<b>procedure</b>', 'notes' => '<img src=x>', 'transferred_at' => '', 'provider_fname' => '', 'provider_lname' => ''];
        $location = ['location_id' => 6, 'location_code' => 'dvmc', 'display_name' => 'DVMC'];
        $html = (new AscView())->dashboard([$patient], [$location], $location);
        self::assertStringNotContainsString('<script>name</script>', $html);
        self::assertStringNotContainsString('<b>procedure</b>', $html);
        self::assertStringNotContainsString('<img src=x>', $html);
    }
}
