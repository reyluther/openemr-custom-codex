<?php

declare(strict_types=1);

namespace QSystem3\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class LocationAssignmentMigrationTest extends TestCase
{
    public function testMigrationOwnsAssignmentsHistoryAuditAndLocationContext(): void
    {
        $sql = file_get_contents(dirname(__DIR__, 2) . '/migrations/003_qsystem3_location_assignments.sql');
        self::assertStringContainsString('CREATE TABLE qsystem3_user_locations', $sql);
        self::assertStringContainsString('active_identity_key', $sql);
        self::assertStringContainsString('UNIQUE KEY uq_qsystem3_user_locations_active', $sql);
        self::assertStringContainsString('assignment_role VARCHAR', $sql);
        self::assertStringNotContainsString('assignment_role ENUM', $sql);
        self::assertStringContainsString('deactivated_by', $sql);
        self::assertStringContainsString('CREATE TABLE qsystem3_admin_audit', $sql);
        self::assertStringContainsString('ADD COLUMN location_id', $sql);
        self::assertStringNotContainsString('REFERENCES users', $sql);
    }

    public function testDownMigrationRemovesOnlyMigration003Ownership(): void
    {
        $sql = file_get_contents(dirname(__DIR__, 2) . '/migrations/003_qsystem3_location_assignments_down.sql');
        self::assertStringContainsString('DROP TABLE qsystem3_user_locations', $sql);
        self::assertStringContainsString('DROP COLUMN description', $sql);
        self::assertStringNotContainsString('DROP TABLE qsystem3_locations', $sql);
        self::assertStringNotContainsString('qsystem3_queue_entries', $sql);
    }
}
