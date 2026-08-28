<?php

declare(strict_types=1);

namespace QSystem3\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class AscAccountProvisioningTest extends TestCase
{
    public function testProvisionerUsesEnvironmentPasswordAndRestrictedAssignment(): void
    {
        $source = file_get_contents(dirname(__DIR__, 2) . '/tools/provision_dvmc_asc_account.php');
        self::assertIsString($source);
        self::assertStringContainsString("getenv('QSYSTEM3_ASC_PASSWORD')", $source);
        self::assertStringNotContainsString("'dvmcasc' => 'dvmcasc'", $source);
        self::assertStringContainsString("'asc_nurse'", $source);
        self::assertStringContainsString('INSERT INTO groups (name, user)', $source);
        self::assertStringContainsString('authorized, fname, lname', $source);
    }
}
