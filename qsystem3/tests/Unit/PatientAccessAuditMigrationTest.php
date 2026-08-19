<?php

declare(strict_types=1);

namespace QSystem3\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class PatientAccessAuditMigrationTest extends TestCase
{
    public function testUpMigrationOwnsOnlyTheAuditTable(): void
    {
        $sql = file_get_contents(dirname(__DIR__, 2) . '/migrations/002_qsystem3_patient_access_audit.sql');
        self::assertIsString($sql);
        self::assertSame(1, preg_match_all('/CREATE\s+TABLE\s+/i', $sql));
        self::assertStringContainsString('CREATE TABLE qsystem3_patient_access_audit', $sql);
        self::assertStringNotContainsString('patient_data', $sql);
    }

    public function testDownMigrationDropsOnlyTheAuditTable(): void
    {
        $sql = trim((string)file_get_contents(dirname(__DIR__, 2) . '/migrations/002_qsystem3_patient_access_audit_down.sql'));
        self::assertSame(1, preg_match_all('/DROP\s+TABLE\s+/i', $sql));
        self::assertStringContainsString('DROP TABLE IF EXISTS qsystem3_patient_access_audit;', $sql);
        self::assertStringNotContainsString('qsystem3_queue_', $sql);
    }
}
