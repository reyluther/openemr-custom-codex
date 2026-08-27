<?php

declare(strict_types=1);

namespace QSystem3\Service;

use RuntimeException;
use ZipArchive;

final class AsrOdtGenerator
{
    public function __construct(private readonly string $templatePath)
    {
    }

    public function generate(array $record): string
    {
        if (!is_file($this->templatePath) || !is_readable($this->templatePath)) {
            throw new RuntimeException('ASR template is unavailable.');
        }
        $temporary = tempnam(sys_get_temp_dir(), 'qsystem3-asr-');
        if ($temporary === false || !copy($this->templatePath, $temporary)) {
            throw new RuntimeException('ASR working copy could not be created.');
        }
        try {
            $archive = new ZipArchive();
            if ($archive->open($temporary) !== true) throw new RuntimeException('ASR template could not be opened.');
            $content = $archive->getFromName('content.xml');
            if (!is_string($content)) {
                $archive->close();
                throw new RuntimeException('ASR template content is unavailable.');
            }
            $content = $this->populate($content, $record);
            if (!$archive->addFromString('content.xml', $content) || !$archive->close()) {
                throw new RuntimeException('ASR document could not be assembled.');
            }
            $document = file_get_contents($temporary);
            if (!is_string($document)) throw new RuntimeException('ASR document could not be read.');
            return $document;
        } finally {
            if (is_file($temporary)) unlink($temporary);
        }
    }

    private function populate(string $xml, array $record): string
    {
        $xml = $this->removeOverflowSignatureRow($xml);
        for ($row = 0; $row < 3; $row++) $xml = $this->removeFinalBlankOrderRow($xml);
        $simple = [
            'MATEO' => (string)($record['lname'] ?? ''),
            'JUNAR' => (string)($record['fname'] ?? ''),
            'GOLLABA ' => (string)($record['mname'] ?? '') . ' ',
            'KNEE SWELLING BILATERAL' => '',
            'Knee tightness x 2 months' => '',
            'Usually after ' => '',
            'sports activities and resolve spontaneious' => '',
            'Incision and drainage foor' => '',
            'Stem cell therapy 2024' => '',
            'anterior drawers test negative with swelling, limited knee flexion bilateral' => '',
            'ANTERIOR CRUCIATE LIGAMENT TEAR PARTIAL WITH EFFUSION BILATERAL ' => (string)($record['procedure_name'] ?? '') . ' ',
            'JOFREY D. ANG,MD' => (string)($record['provider_name'] ?? ''),
            'For arthtrocentesis knee bilateral ' => (string)($record['procedure_name'] ?? '') . ' ',
            'Ultrasound guided intra-articular plasam rich' => (string)($record['special_instructions'] ?? ''),
            'protein injection knee bilateral' => '',
            'Secure consent for procedure' => '',
            'Notify ASC' => '',
            'Prepare materials' => '',
            'Inform Dr Romana Vila (sonologist)' => '',
            'Home meds' => '',
            'Genacol Plus 3 softgel OD before breakfast' => '',
            'Celecoxib (coxidia) 200mg cap q12' => '',
            'Follow up after 1 week' => '',
        ];
        foreach ($simple as $sample => $replacement) {
            $xml = $this->replace($xml, $this->escape($sample), $this->escape($replacement));
        }
        $xml = $this->replaceWriteInRows($xml, $record);
        $xml = $this->replace($xml, 'Type: 󠅷󠅷', 'Type: ☐');
        $xml = $this->replace($xml, 'New 󠅷󠅷 Previous', 'New ☐ Previous');
        $address = trim((string)($record['address'] ?? ''));
        $addressBlank = 'Address: <text:tab/><text:tab/><text:tab/><text:tab/><text:tab/><text:tab/> <text:s text:c="3"/>';
        $addressTabs = max(1, 6 - (int)ceil(mb_strlen($address) / 12));
        $xml = $this->replace($xml, $addressBlank, 'Address: ' . $this->compact($address) . str_repeat('<text:tab/>', $addressTabs) . ' <text:s text:c="3"/>');
        $contactBlank = 'Contact No.: </text:span><text:span text:style-name="T9"><text:tab/></text:span>';
        $xml = $this->replace($xml, $contactBlank, 'Contact No.: ' . $this->compact((string)($record['contact_number'] ?? '')) . '</text:span><text:span text:style-name="T9"/>');
        $xml = $this->replace($xml, '<text:span text:style-name="T3"><text:tab/> <text:s text:c="19"/>Type:', '<text:span text:style-name="T3"><text:tab/>Type:');
        $typeField = '<text:span text:style-name="T3"><text:tab/>Type: ☐</text:span><text:span text:style-name="T10"> </text:span><text:span text:style-name="T3">New ☐ Previous</text:span>';
        $xml = $this->replace($xml, $typeField, '<text:span text:style-name="T3"><text:tab/></text:span><text:span text:style-name="T6">Type: ☐ New ☐ Previous</text:span>');
        $xml = $this->replace($xml, '<text:p text:style-name="P22" loext:marker-style-name="T42"/>', '');
        return $xml;
    }

    private function replaceWriteInRows(string $xml, array $record): string
    {
        $gap = '<text:span text:style-name="T3"><text:s text:c="2"/></text:span>';
        $age = '<text:p text:style-name="P2" loext:marker-style-name="T2">'
            . '<text:span text:style-name="T3">Age:</text:span>' . $this->underline((string)($record['age'] ?? ''), 4) . $gap
            . '<text:span text:style-name="T3">Sex:</text:span>' . $this->underline((string)($record['sex'] ?? ''), 4) . $gap
            . '<text:span text:style-name="T3">Civil Status:</text:span>' . $this->underline((string)($record['marital_status'] ?? ''), 4) . $gap
            . '<text:span text:style-name="T3">Weight:</text:span>' . $this->underline('', 8)
            . '<text:span text:style-name="T3"> kg</text:span>' . $gap
            . '<text:span text:style-name="T3">Height:</text:span>' . $this->underline('', 8) . $gap
            . '<text:span text:style-name="T3">Date of Birth:</text:span>' . $this->underline((string)($record['date_of_birth'] ?? ''), 2)
            . '</text:p>';
        $vitals = '<text:p text:style-name="P2" loext:marker-style-name="T2">'
            . '<text:span text:style-name="T3">Vital Signs: BP:</text:span>' . $this->underline('', 7)
            . '<text:span text:style-name="T3">/</text:span>' . $this->underline('', 7) . $gap
            . '<text:span text:style-name="T3">HR:</text:span>' . $this->underline('', 8) . $gap
            . '<text:span text:style-name="T3">RR:</text:span>' . $this->underline('', 8) . $gap
            . '<text:span text:style-name="T3">Temp.:</text:span>' . $this->underline('', 8)
            . '<text:span text:style-name="T3">°C</text:span>' . $gap
            . '<text:span text:style-name="T3">Date:</text:span>' . $this->underline('', 12) . $gap
            . '<text:span text:style-name="T3">Time:</text:span>' . $this->underline('', 10)
            . '</text:p>';
        $chief = '<text:p text:style-name="P2" loext:marker-style-name="T2">'
            . '<text:span text:style-name="T3">Chief Complaint:</text:span>' . $this->underline('', 55) . $gap
            . '<text:span text:style-name="T3">Allergies:</text:span>' . $this->underline('', 25)
            . '<text:span text:style-name="T15"> ☐ NA</text:span>'
            . '</text:p>';
        $xml = $this->replaceParagraphContaining($xml, 'Age:', $age);
        $xml = $this->replaceParagraphContaining($xml, 'Vital Signs: BP:', $vitals);
        return $this->replaceParagraphContaining($xml, 'Chief Complaint:', $chief);
    }

    private function underline(string $value, int $blankCount): string
    {
        return '<text:span text:style-name="T2">' . $this->escape(trim($value)) . '<text:s text:c="' . $blankCount . '"/></text:span>';
    }

    private function replaceParagraphContaining(string $xml, string $needle, string $replacement): string
    {
        $pattern = '#<text:p text:style-name="P2"[^>]*>(?:(?!</text:p>).)*' . preg_quote($needle, '#') . '(?:(?!</text:p>).)*</text:p>#s';
        $result = preg_replace($pattern, $replacement, $xml, 1, $count);
        if (!is_string($result) || $count !== 1) throw new RuntimeException('ASR write-in row was not found.');
        return $result;
    }

    private function removeOverflowSignatureRow(string $xml): string
    {
        $pattern = '#<table:table-row table:style-name="Table3\.1">(?:(?!</table:table-row>).)*<text:bookmark text:name="_GoBack"/>(?:(?!</table:table-row>).)*</table:table-row>#s';
        $result = preg_replace($pattern, '', $xml, 1, $count);
        if (!is_string($result) || $count !== 1) throw new RuntimeException('ASR overflow row was not found.');
        return $result;
    }

    private function removeFinalBlankOrderRow(string $xml): string
    {
        $pattern = '#<table:table-row table:style-name="Table3\.1">(?:(?!</table:table-row>).)*</table:table-row>(?=</table:table>)#s';
        $result = preg_replace($pattern, '', $xml, 1, $count);
        if (!is_string($result) || $count !== 1) throw new RuntimeException('ASR final blank order row was not found.');
        return $result;
    }

    private function compact(string $value): string
    {
        return '<text:span text:style-name="T5">' . $this->escape(trim($value)) . '</text:span>';
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function replace(string $xml, string $search, string $replacement): string
    {
        if (!str_contains($xml, $search)) throw new RuntimeException('ASR template structure is not recognized.');
        return str_replace($search, $replacement, $xml);
    }
}
