<?php
declare(strict_types=1);namespace QSystem3\Tests\Unit;use PHPUnit\Framework\TestCase;
final class PatientIntakeMigrationTest extends TestCase
{public function testMigrationAddsOpaqueIdempotentHistoryWithoutEnums():void{$u=file_get_contents(dirname(__DIR__,2).'/migrations/005_qsystem3_patient_intake.sql');$d=file_get_contents(dirname(__DIR__,2).'/migrations/005_qsystem3_patient_intake_down.sql');self::assertStringContainsString('public_reference',$u);self::assertStringContainsString('idempotency_key',$u);self::assertStringContainsString('qsystem3_pending_patient_history',$u);self::assertStringContainsString('qsystem3_public_intake_events',$u);self::assertStringNotContainsString(' ENUM',$u);self::assertStringNotContainsString('DROP TABLE qsystem3_pending_patients',$d);}}
