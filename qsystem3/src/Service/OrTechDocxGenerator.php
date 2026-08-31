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
            $demographics = new OrTechDemographicFormatter();
            $defaultName = $demographics->name($record);
            $defaultDate = $this->date((string)($record['asc_transferred_at'] ?? ''));
            $defaultBirthdate = $this->date((string)($record['date_of_birth'] ?? ''));
            $defaultAgeSex = $demographics->ageSex($record);
            foreach ([
                'Hospital No.:' => (string)($record['hospital_number'] ?? ''),
                'Date:' => (string)($record['date'] ?? $defaultDate),
                'Name:' => (string)($record['patient_name'] ?? $defaultName),
                'Birthdate:' => (string)($record['birthdate'] ?? $defaultBirthdate),
                'Age/Sex:' => (string)($record['age_sex'] ?? $defaultAgeSex),
                'CS:' => (string)($record['civil_status'] ?? $demographics->civilStatus($record)),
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
            $this->fillCaseType($document, $xpath, (string)($record['case_type'] ?? ''));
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
        if ($label === 'Operative technique:') {
            $textParagraph = $xpath->query('following-sibling::w:p[1]', $paragraph)?->item(0);
            if (!$textParagraph instanceof DOMElement) throw new RuntimeException('OR Tech operative technique area is invalid.');
            $this->compactParagraphSpacing($document, $xpath, $textParagraph);
            $this->appendMultilineText($document, $textParagraph, $value);
            return;
        }
        if ($cell instanceof DOMElement && in_array($label, ['Hospital No.:', 'Date:', 'Name:', 'Birthdate:', 'Age/Sex:', 'CS:'], true)) {
            $this->keepCellOnOneLine($document, $xpath, $cell);
        }
        $usesHangingAlignment = in_array($label, ['Procedure Done/Operation :', 'Preoperative Diagnosis :', 'Postoperative Diagnosis:'], true);
        if ($usesHangingAlignment) {
            $this->alignWrappedTextAfterLabel($document, $xpath, $paragraph);
            foreach (iterator_to_array($paragraph->childNodes) as $child) {
                if ($child instanceof DOMElement && $child->localName !== 'pPr') {
                    $paragraph->removeChild($child);
                }
            }
            $normalizedLabel = str_replace(' :', ':', $label);
            $this->appendText($document, $paragraph, $normalizedLabel . ' ' . $value);
            return;
        }
        $run = $document->createElementNS(self::WORD_NS, 'w:r');
        $text = $document->createElementNS(self::WORD_NS, 'w:t');
        $text->setAttributeNS('http://www.w3.org/XML/1998/namespace', 'xml:space', 'preserve');
        $text->appendChild($document->createTextNode($value));
        $run->appendChild($text);
        $paragraph->appendChild($run);
    }

    private function alignWrappedTextAfterLabel(DOMDocument $document, DOMXPath $xpath, DOMElement $paragraph): void
    {
        $properties = $xpath->query('./w:pPr', $paragraph)?->item(0);
        if (!$properties instanceof DOMElement) {
            $properties = $document->createElementNS(self::WORD_NS, 'w:pPr');
            $paragraph->insertBefore($properties, $paragraph->firstChild);
        }
        $indent = $xpath->query('./w:ind', $properties)?->item(0);
        if (!$indent instanceof DOMElement) {
            $indent = $document->createElementNS(self::WORD_NS, 'w:ind');
            $properties->appendChild($indent);
        }
        // 2.05 inches: immediately after the longest of the three labels.
        $indent->setAttributeNS(self::WORD_NS, 'w:left', '2952');
        $indent->setAttributeNS(self::WORD_NS, 'w:hanging', '2952');
    }

    private function keepCellOnOneLine(DOMDocument $document, DOMXPath $xpath, DOMElement $cell): void
    {
        $properties = $xpath->query('./w:tcPr', $cell)?->item(0);
        if (!$properties instanceof DOMElement) {
            $properties = $document->createElementNS(self::WORD_NS, 'w:tcPr');
            $cell->insertBefore($properties, $cell->firstChild);
        }
        foreach (['w:noWrap', 'w:tcFitText'] as $name) {
            $properties->appendChild($document->createElementNS(self::WORD_NS, $name));
        }
    }

    private function compactParagraphSpacing(DOMDocument $document, DOMXPath $xpath, DOMElement $paragraph): void
    {
        $properties = $xpath->query('./w:pPr', $paragraph)?->item(0);
        if (!$properties instanceof DOMElement) {
            $properties = $document->createElementNS(self::WORD_NS, 'w:pPr');
            $paragraph->insertBefore($properties, $paragraph->firstChild);
        }
        $spacing = $xpath->query('./w:spacing', $properties)?->item(0);
        if (!$spacing instanceof DOMElement) {
            $spacing = $document->createElementNS(self::WORD_NS, 'w:spacing');
            $properties->appendChild($spacing);
        }
        $spacing->setAttributeNS(self::WORD_NS, 'w:before', '0');
        $spacing->setAttributeNS(self::WORD_NS, 'w:after', '0');
        $spacing->setAttributeNS(self::WORD_NS, 'w:line', '200');
        $spacing->setAttributeNS(self::WORD_NS, 'w:lineRule', 'auto');
    }

    private function appendMultilineText(DOMDocument $document, DOMElement $paragraph, string $value): void
    {
        $run = $document->createElementNS(self::WORD_NS, 'w:r');
        foreach (preg_split('/\R/u', $value) ?: [$value] as $index => $line) {
            if ($index > 0) $run->appendChild($document->createElementNS(self::WORD_NS, 'w:br'));
            $text = $document->createElementNS(self::WORD_NS, 'w:t');
            $text->setAttributeNS('http://www.w3.org/XML/1998/namespace', 'xml:space', 'preserve');
            $text->appendChild($document->createTextNode($line));
            $run->appendChild($text);
        }
        $paragraph->appendChild($run);
    }

    private function date(string $value): string
    {
        $timestamp = strtotime($value);
        return $timestamp === false ? '' : date('n/j/y', $timestamp);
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

    private function fillCaseType(DOMDocument $document, DOMXPath $xpath, string $caseType): void
    {
        if (!in_array($caseType, ['', 'major', 'minor'], true)) throw new \InvalidArgumentException('OR Tech case type is invalid.');
        if ($caseType === '') return;
        $paragraph = $xpath->query('//w:p[contains(normalize-space(string(.)), "Major Case") and contains(normalize-space(string(.)), "Minor Case")]')?->item(0);
        if (!$paragraph instanceof DOMElement) throw new RuntimeException('OR Tech case checkboxes were not found.');
        $boxes = $xpath->query('.//w:txbxContent/w:p', $paragraph);
        if ($boxes === false || $boxes->length !== 4) throw new RuntimeException('OR Tech case checkboxes are invalid.');
        // The template stores the floating Minor checkbox before the Major
        // checkbox even though Major appears first visually on the page.
        $selectedOffset = $caseType === 'major' ? 2 : 0;
        for ($index = $selectedOffset; $index < $selectedOffset + 2; $index++) {
            $boxParagraph = $boxes->item($index);
            if ($boxParagraph instanceof DOMElement) $this->appendText($document, $boxParagraph, 'X');
        }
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
