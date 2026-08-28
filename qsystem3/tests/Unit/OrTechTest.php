<?php

declare(strict_types=1);

namespace QSystem3\Tests\Unit;

use PHPUnit\Framework\TestCase;
use QSystem3\Service\OrTechDocxGenerator;

final class OrTechTest extends TestCase
{
    public function testGeneratedDocxPreservesTemplateAndPrefillsAvailableData(): void
    {
        $template = dirname(__DIR__, 3) . '/docs/Ortech.docx';
        $record = [
            'patient_pid' => 3005, 'fname' => 'Ana', 'mname' => 'Maria', 'lname' => 'Santos',
            'date_of_birth' => '1990-02-03', 'age' => '36', 'sex' => 'Female',
            'marital_status' => 'Married', 'provider_name' => 'Rey Luther Itchon',
            'procedure_name' => 'Knee <arthroscopy>', 'asc_transferred_at' => '2026-08-27 10:00:00',
        ];
        $bytes = (new OrTechDocxGenerator($template))->generate($record);
        $temporary = tempnam(sys_get_temp_dir(), 'or-tech-test-');
        self::assertNotFalse($temporary);
        file_put_contents($temporary, $bytes);
        $master = new \ZipArchive();
        $generated = new \ZipArchive();
        self::assertTrue($master->open($template));
        self::assertTrue($generated->open($temporary));
        $xml = $generated->getFromName('word/document.xml');
        self::assertIsString($xml);
        foreach (['3005', '08/27/2026', 'Ana Maria Santos', '02/03/1990', '36 / Female', 'Married', 'Rey Luther Itchon', 'Knee &lt;arthroscopy&gt;'] as $value) {
            self::assertStringContainsString($value, $xml);
        }
        self::assertSame($master->getFromName('word/styles.xml'), $generated->getFromName('word/styles.xml'));
        self::assertSame($master->getFromName('word/media/image1.png'), $generated->getFromName('word/media/image1.png'));
        self::assertSame($master->getFromName('word/media/image2.png'), $generated->getFromName('word/media/image2.png'));
        $master->close();
        $generated->close();
        unlink($temporary);
    }
}
