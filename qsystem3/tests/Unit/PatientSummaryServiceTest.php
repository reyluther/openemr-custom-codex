<?php

declare(strict_types=1);

namespace QSystem3\Tests\Unit;

use PHPUnit\Framework\TestCase;
use QSystem3\Service\PatientSummaryService;
use QSystem3\Tests\Support\FakeDatabaseAdapter;
use QSystem3\View\SecretaryView;

final class PatientSummaryServiceTest extends TestCase
{
    public function testInvalidPidIsRejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        (new PatientSummaryService(new FakeDatabaseAdapter()))->find(0, 1);
    }

    public function testMissingPatientReturnsNullWithoutQueueQuery(): void
    {
        $db = new FakeDatabaseAdapter();
        $db->oneResults[] = null;
        self::assertNull((new PatientSummaryService($db))->find(9, 1));
        self::assertCount(1, $db->queries);
    }

    public function testUnsafeClinicalCategoriesAreOmittedAndOutputIsEscaped(): void
    {
        $db = new FakeDatabaseAdapter();
        $db->oneResults[] = [
            'pid' => 7, 'fname' => '<script>alert(1)</script>', 'mname' => '', 'lname' => 'Patient',
            'date_of_birth' => '2000-01-01', 'sex' => 'Female', 'phone_home' => '', 'phone_cell' => '',
            'street' => 'Safe Street', 'city' => 'City', 'state' => 'State', 'postal_code' => '1000',
            'assigned_provider_id' => null, 'provider_fname' => '', 'provider_lname' => '',
        ];
        $db->oneResults[] = null;
        $db->allResults[] = [];
        $summary = (new PatientSummaryService($db))->find(7, 2);
        self::assertSame([7, 2], $db->queries[1]['parameters']);

        self::assertSame(['encounters', 'laboratory_results', 'radiology_results', 'medications', 'documents'], $summary['omitted_clinical_categories']);
        $html = (new SecretaryView())->patientSummary($summary);
        self::assertStringNotContainsString('<script>', $html);
        self::assertStringContainsString('&lt;script&gt;', $html);
        self::assertStringNotContainsString('method="post"', strtolower($html));
        self::assertStringNotContainsString('type="file"', strtolower($html));
    }
}
