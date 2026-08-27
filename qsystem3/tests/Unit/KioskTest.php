<?php

declare(strict_types=1);

namespace QSystem3\Tests\Unit;

use PHPUnit\Framework\TestCase;
use QSystem3\Repository\KioskRepository;
use QSystem3\Service\KioskService;
use QSystem3\Tests\Support\FakeDatabaseAdapter;
use QSystem3\View\KioskView;

final class KioskTest extends TestCase
{
    public function testSnapshotExposesOnlyPublicPatientFields(): void
    {
        $db = new FakeDatabaseAdapter();
        $db->allResults = [[[
            'id' => 41, 'patient_pid' => 3005, 'display_name_snapshot' => 'Rey Luther Itchon',
            'state' => 'called', 'version' => 7, 'last_called_at' => '2026-08-27 09:30:00',
        ]]];
        $snapshot = (new KioskService(new KioskRepository($db)))->snapshot(6);

        self::assertSame(['pid', 'initials', 'status', 'called', 'call_token'], array_keys($snapshot['patients'][0]));
        self::assertSame(3005, $snapshot['patients'][0]['pid']);
        self::assertSame('R. L. I.', $snapshot['patients'][0]['initials']);
        self::assertSame('Now Calling', $snapshot['patients'][0]['status']);
        self::assertStringNotContainsString('Rey', json_encode($snapshot, JSON_THROW_ON_ERROR));
    }

    public function testRepositoryScopesPublicQueueToOneActiveLocation(): void
    {
        $db = new FakeDatabaseAdapter();
        $db->allResults = [[]];
        (new KioskRepository($db))->activePatients(6);

        self::assertSame([6], $db->queries[0]['parameters']);
        self::assertStringContainsString('location_id = ?', $db->queries[0]['sql']);
        self::assertStringContainsString('active = 1', $db->queries[0]['sql']);
        self::assertStringNotContainsString('date_of_birth', $db->queries[0]['sql']);
    }

    public function testKioskShellContainsNoPatientDetails(): void
    {
        $html = (new KioskView())->page(['location_code' => 'dvmc', 'display_name' => 'DVMC Bone and Joints']);
        self::assertStringContainsString('/qsystem3/dvmc/kiosk/data', $html);
        self::assertStringNotContainsString('Enable Chime', $html);
        self::assertStringNotContainsString('display_name_snapshot', $html);
    }

    public function testInitialsHandlesWhitespaceAndEmptyNames(): void
    {
        self::assertSame('M. U.', KioskService::initials('  Malab   Ualat  '));
        self::assertSame('—', KioskService::initials(''));
    }

    public function testBrowserRendererUsesTextContentForPatientData(): void
    {
        $javascript = file_get_contents(dirname(__DIR__, 2) . '/public/assets/kiosk.js');
        self::assertIsString($javascript);
        self::assertStringContainsString('identity.textContent', $javascript);
        self::assertStringNotContainsString('innerHTML', $javascript);
        self::assertStringContainsString('setInterval(refresh, 3000)', $javascript);
        self::assertStringContainsString('enableAudio();', $javascript);
    }
}
