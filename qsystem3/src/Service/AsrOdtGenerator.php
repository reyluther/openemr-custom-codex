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
        $xml = $this->replace($xml, 'Type: 󠅷󠅷', 'Type: ☐');
        $xml = $this->replace($xml, 'New 󠅷󠅷 Previous', 'New ☐ Previous');
        $xml = $this->replace($xml, 'Address: <text:tab/>', 'Address: ' . $this->escape((string)($record['address'] ?? '')) . '<text:tab/>');
        $xml = $this->replace($xml, 'Contact No.: </text:span>', 'Contact No.: ' . $this->escape((string)($record['contact_number'] ?? '')) . '</text:span>');
        $xml = $this->replace($xml, 'Age: <text:s text:c="12"/>Sex:', 'Age: ' . $this->fixed((string)($record['age'] ?? ''), 12) . 'Sex:');
        $xml = $this->replace($xml, 'Sex: <text:s text:c="12"/>Civil Status:', 'Sex: ' . $this->fixed((string)($record['sex'] ?? ''), 12) . 'Civil Status:');
        $xml = $this->replace($xml, 'Civil Status: <text:s text:c="11"/>Weight:', 'Civil Status: ' . $this->fixed((string)($record['marital_status'] ?? ''), 11) . 'Weight:');
        $xml = $this->replace($xml, 'Date of Birth:</text:span>', 'Date of Birth: ' . $this->escape((string)($record['date_of_birth'] ?? '')) . '</text:span>');
        $xml = $this->replace($xml, '<text:p text:style-name="P22" loext:marker-style-name="T42"/>', '');
        return $xml;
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

    private function fixed(string $value, int $width): string
    {
        $value = mb_substr(trim($value), 0, $width);
        $spaces = max(1, $width - mb_strlen($value));
        return $this->escape($value) . '<text:s text:c="' . $spaces . '"/>';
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
