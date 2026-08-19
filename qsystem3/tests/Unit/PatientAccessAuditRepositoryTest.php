<?php

declare(strict_types=1);

namespace QSystem3\Tests\Unit;

use PHPUnit\Framework\TestCase;
use QSystem3\Repository\PatientAccessAuditRepository;
use QSystem3\Tests\Support\FakeDatabaseAdapter;

final class PatientAccessAuditRepositoryTest extends TestCase
{
    public function testAuditIsAppendOnlyAndMetadataIsAllowListed(): void
    {
        $db = new FakeDatabaseAdapter();
        $repository = new PatientAccessAuditRepository($db);
        $repository->append(null, 7, 'jona', 3, 'patient_search', 'secretary_patient_search', [
            'result_count' => 2,
            'filter_count' => 1,
            'query_text' => 'must not be stored',
            'patient_name' => 'must not be stored',
        ]);

        self::assertStringStartsWith('INSERT INTO qsystem3_patient_access_audit', trim($db->queries[0]['sql']));
        self::assertStringNotContainsString('must not be stored', implode('|', array_map('strval', $db->queries[0]['parameters'])));
        self::assertStringNotContainsString('UPDATE', strtoupper($db->queries[0]['sql']));
        self::assertStringNotContainsString('DELETE', strtoupper($db->queries[0]['sql']));
    }
}
