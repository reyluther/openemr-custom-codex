<?php

declare(strict_types=1);

namespace QSystem3\Tests\Unit;

use PHPUnit\Framework\TestCase;
use QSystem3\Repository\AsrRepository;
use QSystem3\Service\AsrService;
use QSystem3\Service\AsrOdtGenerator;
use QSystem3\Tests\Support\FakeDatabaseAdapter;
use QSystem3\View\DoctorView;
use QSystem3\View\SecretaryView;

final class AsrTest extends TestCase
{
    public function testRepositoryRestrictsDocumentToDvmcAscQueueEntry(): void
    {
        $db = new FakeDatabaseAdapter();
        $db->oneResults = [null];
        (new AsrRepository($db))->forQueueEntry(91, 6);
        self::assertSame([91, 6], $db->queries[0]['parameters']);
        self::assertStringContainsString("l.location_code = 'dvmc'", $db->queries[0]['sql']);
        self::assertStringContainsString("q.state = 'sent_to_asc'", $db->queries[0]['sql']);
        self::assertStringContainsString('JOIN qsystem3_asc_items', $db->queries[0]['sql']);
    }

    public function testServicePrefillsOpenEmrDemographicsAndAscDetails(): void
    {
        $db = new FakeDatabaseAdapter();
        $db->oneResults = [[
            'fname' => 'Ana', 'mname' => 'Maria', 'lname' => 'Santos', 'patient_pid' => 3005,
            'date_of_birth' => '1990-02-03', 'sex' => 'Female', 'marital_status' => 'Married',
            'street' => 'One Street', 'city' => 'Davao', 'address_state' => 'Davao del Sur',
            'postal_code' => '8000', 'country_code' => 'PH', 'phone_cell' => '+639171234567',
            'phone_home' => '', 'procedure_name' => 'Arthroscopy', 'special_instructions' => 'Latex allergy',
            'provider_fname' => 'Rey', 'provider_mname' => 'Luther', 'provider_lname' => 'Itchon',
            'previous_visit_count' => 1,
        ]];
        $record = (new AsrService(new AsrRepository($db)))->load(91, 6);
        self::assertSame('One Street, Davao, Davao del Sur, 8000, PH', $record['address']);
        self::assertSame('+639171234567', $record['contact_number']);
        self::assertSame('Rey Luther Itchon', $record['provider_name']);
        self::assertSame('Previous', $record['patient_type']);
        self::assertSame('Arthroscopy', $record['procedure_name']);
        self::assertSame('Latex allergy', $record['special_instructions']);
    }

    public function testGeneratedOdtPreservesMasterAssetsAndPrefillsSafely(): void
    {
        $record = ['patient_pid' => 3005, 'lname' => 'Santos', 'fname' => 'Ana', 'mname' => 'Maria', 'address' => 'Davao', 'contact_number' => '+639171234567', 'age' => '36', 'sex' => 'Female', 'marital_status' => 'Married', 'date_of_birth' => '1990-02-03', 'patient_type' => 'Previous', 'procedure_name' => '<b>Arthroscopy</b>', 'special_instructions' => '<script>alert(1)</script>', 'provider_name' => 'Rey Itchon'];
        $template = dirname(__DIR__, 3) . '/docs/asr.odt';
        $document = (new AsrOdtGenerator($template))->generate($record);
        $temporary = tempnam(sys_get_temp_dir(), 'asr-test-');
        self::assertNotFalse($temporary);
        file_put_contents($temporary, $document);
        $master = new \ZipArchive(); $generated = new \ZipArchive();
        self::assertTrue($master->open($template)); self::assertTrue($generated->open($temporary));
        $xml = $generated->getFromName('content.xml');
        self::assertIsString($xml);
        self::assertStringContainsString('Santos', $xml);
        self::assertStringContainsString('Married', $xml);
        self::assertStringContainsString('Hospital No.:</text:span>', $xml);
        self::assertStringContainsString('Type: ☐', $xml);
        self::assertStringContainsString('New ☐ Previous', $xml);
        self::assertStringNotContainsString('_GoBack', $xml);
        self::assertStringNotContainsString('text:style-name="P22"', $xml);
        self::assertStringContainsString('Age:</text:span><text:span text:style-name="T2">36', $xml);
        self::assertStringContainsString('Vital Signs: BP:</text:span><text:span text:style-name="T2">', $xml);
        self::assertStringContainsString('Chief Complaint:</text:span><text:span text:style-name="T2">', $xml);
        self::assertStringNotContainsString('draw:name="Straight Arrow Connector 17"', $xml);
        self::assertStringContainsString('&lt;b&gt;Arthroscopy&lt;/b&gt;', $xml);
        self::assertStringNotContainsString('<script>alert(1)</script>', $xml);
        self::assertStringNotContainsString('MATEO', $xml);
        self::assertStringNotContainsString('JOFREY D. ANG', $xml);
        self::assertStringNotContainsString('KNEE SWELLING BILATERAL', $xml);
        self::assertSame($master->getFromName('styles.xml'), $generated->getFromName('styles.xml'));
        self::assertSame($master->getFromName('Pictures/1000000100000084000000844EE2E8E8.png'), $generated->getFromName('Pictures/1000000100000084000000844EE2E8E8.png'));
        self::assertSame($master->getFromName('Pictures/10000001000001C80000001AF682A819.png'), $generated->getFromName('Pictures/10000001000001C80000001AF682A819.png'));
        $master->close(); $generated->close(); unlink($temporary);
    }

    public function testPrintButtonsAppearOnlyForDvmcAscRows(): void
    {
        $row = ['id' => 91, 'patient_pid' => 3005, 'display_name_snapshot' => 'Ana Santos', 'date_of_birth_snapshot' => '1990-02-03', 'senior_snapshot' => 0, 'state' => 'sent_to_asc', 'priority_class' => 'standard', 'enqueued_at' => '2026-08-27 10:00:00', 'lab_returned_at' => null, 'call_attempt_count' => 0, 'version' => 2, 'waiting_minutes' => 5, 'provider_fname' => 'Rey', 'provider_lname' => 'Itchon', 'location_name' => 'DVMC'];
        $location = ['location_id' => 6, 'location_code' => 'dvmc', 'display_name' => 'DVMC'];
        $doctor = (new DoctorView())->dashboard([], null, [], [], [], [], [$row], [$location], $location);
        self::assertStringContainsString('/qsystem3/dvmc/doctor/asr?queue_id=91', $doctor);

        $secretaryView = new SecretaryView();
        $secretaryView->setLocationContext([$location], $location);
        $secretary = $secretaryView->queues([$row], [$location], [], []);
        self::assertStringContainsString('/qsystem3/dvmc/secretary/asr?queue_id=91', $secretary);

        $other = ['location_id' => 7, 'location_code' => 'smc', 'display_name' => 'SMC'];
        self::assertStringNotContainsString('Print ASR', (new DoctorView())->dashboard([], null, [], [], [], [], [$row], [$other], $other));
    }
}
