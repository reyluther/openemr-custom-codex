<?php

declare(strict_types=1);

namespace QSystem3\Service;

use DOMDocument;
use DOMElement;
use DOMXPath;
use RuntimeException;
use ZipArchive;

final class OrTechDocxGenerator
{
    private const WORD_NS = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';

    public function __construct(private readonly string $templatePath)
    {
    }

    public function generate(array $record): string
    {
        if (!is_file($this->templatePath) || !is_readable($this->templatePath)) {
            throw new RuntimeException('OR Tech template is unavailable.');
        }
        $temporary = tempnam(sys_get_temp_dir(), 'qsystem3-or-tech-');
        if ($temporary === false || !copy($this->templatePath, $temporary)) {
            throw new RuntimeException('OR Tech working copy could not be created.');
        }
        try {
            $archive = new ZipArchive();
            if ($archive->open($temporary) !== true) throw new RuntimeException('OR Tech template could not be opened.');
            $xml = $archive->getFromName('word/document.xml');
            if (!is_string($xml)) {
                $archive->close();
                throw new RuntimeException('OR Tech template content is unavailable.');
            }
            $document = new DOMDocument();
            $document->preserveWhiteSpace = true;
            if (!$document->loadXML($xml, LIBXML_NONET)) {
                $archive->close();
                throw new RuntimeException('OR Tech template content is invalid.');
            }
            $xpath = new DOMXPath($document);
            $xpath->registerNamespace('w', self::WORD_NS);
            $this->widenDemographicValueColumns($xpath);
            $defaultName = trim(implode(' ', array_filter([
                (string)($record['fname'] ?? ''), (string)($record['mname'] ?? ''), (string)($record['lname'] ?? ''),
            ])));
            $defaultDate = $this->date((string)($record['asc_transferred_at'] ?? ''));
            $defaultBirthdate = $this->date((string)($record['date_of_birth'] ?? ''));
            $defaultAgeSex = trim((string)($record['age'] ?? '') . ((string)($record['sex'] ?? '') === '' ? '' : ' / ' . (string)$record['sex']));
            foreach ([
                'Hospital No.:' => (string)($record['hospital_number'] ?? $record['patient_pid'] ?? ''),
                'Date:' => (string)($record['date'] ?? $defaultDate),
                'Name:' => (string)($record['patient_name'] ?? $defaultName),
                'Birthdate:' => (string)($record['birthdate'] ?? $defaultBirthdate),
                'Age/Sex:' => (string)($record['age_sex'] ?? $defaultAgeSex),
                'CS:' => (string)($record['civil_status'] ?? $record['marital_status'] ?? ''),
                'Surgeon:' => (string)($record['surgeon'] ?? $record['provider_name'] ?? ''),
                'Assist:' => (string)($record['assist'] ?? ''),
                'Anesthesiologist:' => (string)($record['anesthesiologist'] ?? ''),
                'Scrub:' => (string)($record['scrub'] ?? ''),
                'Anesthesia used:' => (string)($record['anesthesia_used'] ?? ''),
                'Circulating:' => (string)($record['circulating'] ?? ''),
                'Time Started:' => (string)($record['time_started'] ?? ''),
                'Time Ended:' => (string)($record['time_ended'] ?? ''),
                'Procedure Done/Operation :' => (string)($record['procedure_name'] ?? ''),
                'Preoperative Diagnosis :' => (string)($record['preoperative_diagnosis'] ?? ''),
                'Postoperative Diagnosis:' => (string)($record['postoperative_diagnosis'] ?? ''),
                'Findings:' => (string)($record['findings'] ?? ''),
                'Operative technique:' => (string)($record['operative_technique'] ?? ''),
            ] as $label => $value) {
                $this->fillField($document, $xpath, $label, trim($value));
            }
            $this->formatTableLabels($document, $xpath);
            $this->fillRvsRow($document, $xpath, $record);
            $assembled = $document->saveXML();
            if (!is_string($assembled) || !$archive->addFromString('word/document.xml', $assembled) || !$archive->close()) {
                throw new RuntimeException('OR Tech document could not be assembled.');
            }
            $result = file_get_contents($temporary);
            if (!is_string($result)) throw new RuntimeException('OR Tech document could not be read.');
            return $result;
        } finally {
            if (is_file($temporary)) unlink($temporary);
        }
    }

    private function fillField(DOMDocument $document, DOMXPath $xpath, string $label, string $value): void
    {
        $literal = $this->xpathLiteral($label);
        $nodes = $xpath->query('//w:tc[normalize-space(string(.))=' . $literal . ']/following-sibling::w:tc[1]');
        $cell = $nodes?->item(0);
        $paragraph = $cell instanceof DOMElement ? $xpath->query('.//w:p[1]', $cell)?->item(0) : $xpath->query('//w:p[normalize-space(string(.))=' . $literal . ']')?->item(0);
        if (!$paragraph instanceof DOMElement) throw new RuntimeException('OR Tech template field is invalid: ' . $label);
        if ($value === '') return;
        $demographic = $cell instanceof DOMElement && in_array($label, ['Hospital No.:', 'Date:', 'Name:', 'Birthdate:', 'Age/Sex:', 'CS:'], true);
        if ($demographic) {
            $this->keepCellOnOneLine($document, $xpath, $cell);
        }
        $run = $document->createElementNS(self::WORD_NS, 'w:r');
        if ($demographic) {
            $runProperties = $document->createElementNS(self::WORD_NS, 'w:rPr');
            $halfPoints = $this->demographicFontSize($label, mb_strlen($value));
            foreach (['w:sz', 'w:szCs'] as $sizeName) {
                $size = $document->createElementNS(self::WORD_NS, $sizeName);
                $size->setAttributeNS(self::WORD_NS, 'w:val', (string)$halfPoints);
                $runProperties->appendChild($size);
            }
            $run->appendChild($runProperties);
            $value = str_replace(' ', "\u{00A0}", $value);
        }
        $text = $document->createElementNS(self::WORD_NS, 'w:t');
        $text->setAttributeNS('http://www.w3.org/XML/1998/namespace', 'xml:space', 'preserve');
        $text->appendChild($document->createTextNode($value));
        $run->appendChild($text);
        $paragraph->appendChild($run);
    }

    private function demographicFontSize(string $label, int $length): int
    {
        return match ($label) {
            'Name:' => $length > 48 ? 10 : ($length > 36 ? 12 : ($length > 24 ? 14 : 18)),
            'Date:', 'Birthdate:' => 14,
            'Age/Sex:', 'CS:' => $length > 10 ? 10 : 12,
            default => 16,
        };
    }

    private function keepCellOnOneLine(DOMDocument $document, DOMXPath $xpath, DOMElement $cell): void
    {
        $properties = $xpath->query('./w:tcPr', $cell)?->item(0);
        if (!$properties instanceof DOMElement) {
            $properties = $document->createElementNS(self::WORD_NS, 'w:tcPr');
            $cell->insertBefore($properties, $cell->firstChild);
        }
        $properties->appendChild($document->createElementNS(self::WORD_NS, 'w:noWrap'));
    }

    private function widenDemographicValueColumns(DOMXPath $xpath): void
    {
        $widths = [1500, 3884, 1050, 565, 857, 850, 1086, 500, 1200];
        $table = $xpath->query('//w:tbl[1]')?->item(0);
        if (!$table instanceof DOMElement) throw new RuntimeException('OR Tech demographic table was not found.');
        $gridColumns = $xpath->query('./w:tblGrid/w:gridCol', $table);
        if ($gridColumns === false || $gridColumns->length !== count($widths)) throw new RuntimeException('OR Tech demographic table grid is invalid.');
        foreach ($widths as $index => $width) $gridColumns->item($index)?->setAttributeNS(self::WORD_NS, 'w:w', (string)$width);
        foreach ($xpath->query('./w:tr', $table) ?: [] as $row) {
            $column = 0;
            foreach ($xpath->query('./w:tc', $row) ?: [] as $cell) {
                $spanNode = $xpath->query('./w:tcPr/w:gridSpan', $cell)?->item(0);
                $span = $spanNode instanceof DOMElement ? max(1, (int)$spanNode->getAttributeNS(self::WORD_NS, 'val')) : 1;
                $cellWidth = array_sum(array_slice($widths, $column, $span));
                $widthNode = $xpath->query('./w:tcPr/w:tcW', $cell)?->item(0);
                if ($widthNode instanceof DOMElement) $widthNode->setAttributeNS(self::WORD_NS, 'w:w', (string)$cellWidth);
                $column += $span;
            }
        }
    }

    private function formatTableLabels(DOMDocument $document, DOMXPath $xpath): void
    {
        $sizes = [
            'Hospital No.:' => 14, 'Date:' => 16, 'Name:' => 16, 'Birthdate:' => 14,
            'Age/Sex:' => 12, 'CS:' => 12, 'Surgeon:' => 14, 'Assist:' => 14,
            'Anesthesiologist:' => 10, 'Scrub:' => 14, 'Anesthesia used:' => 12,
            'Circulating:' => 12, 'Time Started:' => 12, 'Time Ended:' => 12,
        ];
        foreach ($sizes as $label => $halfPoints) {
            $cell = $xpath->query('//w:tbl[1]/w:tr/w:tc[normalize-space(string(.))=' . $this->xpathLiteral($label) . ']')?->item(0);
            if (!$cell instanceof DOMElement) throw new RuntimeException('OR Tech table label was not found: ' . $label);
            $properties = $xpath->query('./w:tcPr', $cell)?->item(0);
            if ($properties instanceof DOMElement && $xpath->query('./w:noWrap', $properties)?->length === 0) {
                $properties->appendChild($document->createElementNS(self::WORD_NS, 'w:noWrap'));
            }
            foreach ($xpath->query('.//w:r', $cell) ?: [] as $run) {
                if (!$run instanceof DOMElement) continue;
                $runProperties = $xpath->query('./w:rPr', $run)?->item(0);
                if (!$runProperties instanceof DOMElement) {
                    $runProperties = $document->createElementNS(self::WORD_NS, 'w:rPr');
                    $run->insertBefore($runProperties, $run->firstChild);
                }
                foreach (['w:sz', 'w:szCs'] as $sizeName) {
                    $size = $xpath->query('./' . $sizeName, $runProperties)?->item(0);
                    if (!$size instanceof DOMElement) {
                        $size = $document->createElementNS(self::WORD_NS, $sizeName);
                        $runProperties->appendChild($size);
                    }
                    $size->setAttributeNS(self::WORD_NS, 'w:val', (string)$halfPoints);
                }
            }
            foreach ($xpath->query('.//w:t', $cell) ?: [] as $text) {
                $text->nodeValue = str_replace(' ', "\u{00A0}", (string)$text->nodeValue);
            }
        }
    }

    private function date(string $value): string
    {
        $timestamp = strtotime($value);
        return $timestamp === false ? '' : date('m/d/Y', $timestamp);
    }

    private function fillRvsRow(DOMDocument $document, DOMXPath $xpath, array $record): void
    {
        $nodes = $xpath->query('//w:p[contains(normalize-space(string(.)), "RVS code") and contains(normalize-space(string(.)), "1st case rate")]');
        $paragraph = $nodes?->item(0);
        if (!$paragraph instanceof DOMElement) throw new RuntimeException('OR Tech RVS row was not found.');
        foreach (iterator_to_array($paragraph->childNodes) as $child) {
            if ($child instanceof DOMElement && $child->localName !== 'pPr') $paragraph->removeChild($child);
        }
        $this->appendText($document, $paragraph, 'RVS code: ' . trim((string)($record['rvs_code'] ?? ''))
            . '     1st case rate: ' . trim((string)($record['first_case_rate'] ?? ''))
            . '     2nd case rate: ' . trim((string)($record['second_case_rate'] ?? '')));
    }

    private function appendText(DOMDocument $document, DOMElement $paragraph, string $value): void
    {
        $run = $document->createElementNS(self::WORD_NS, 'w:r');
        $text = $document->createElementNS(self::WORD_NS, 'w:t');
        $text->setAttributeNS('http://www.w3.org/XML/1998/namespace', 'xml:space', 'preserve');
        $text->appendChild($document->createTextNode($value));
        $run->appendChild($text);
        $paragraph->appendChild($run);
    }

    private function xpathLiteral(string $value): string
    {
        return "'" . str_replace("'", "',\"'\",'", $value) . "'";
    }
}
