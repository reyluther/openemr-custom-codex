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
            $name = trim(implode(' ', array_filter([
                (string)($record['fname'] ?? ''), (string)($record['mname'] ?? ''), (string)($record['lname'] ?? ''),
            ])));
            $date = $this->date((string)($record['asc_transferred_at'] ?? ''));
            $birthdate = $this->date((string)($record['date_of_birth'] ?? ''));
            $ageSex = trim((string)($record['age'] ?? '') . ((string)($record['sex'] ?? '') === '' ? '' : ' / ' . (string)$record['sex']));
            foreach ([
                'Hospital No.:' => (string)($record['patient_pid'] ?? ''),
                'Date:' => $date,
                'Name:' => $name,
                'Birthdate:' => $birthdate,
                'Age/Sex:' => $ageSex,
                'CS:' => (string)($record['marital_status'] ?? ''),
                'Surgeon:' => (string)($record['provider_name'] ?? ''),
                'Procedure Done/Operation:' => (string)($record['procedure_name'] ?? ''),
            ] as $label => $value) {
                $this->fillCellAfter($document, $xpath, $label, trim($value));
            }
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

    private function fillCellAfter(DOMDocument $document, DOMXPath $xpath, string $label, string $value): void
    {
        $literal = $this->xpathLiteral($label);
        $nodes = $xpath->query('//w:tc[normalize-space(string(.))=' . $literal . ']/following-sibling::w:tc[1]');
        $cell = $nodes?->item(0);
        if (!$cell instanceof DOMElement) throw new RuntimeException('OR Tech template field was not found: ' . $label);
        $paragraph = $xpath->query('.//w:p[1]', $cell)?->item(0);
        if (!$paragraph instanceof DOMElement) throw new RuntimeException('OR Tech template field is invalid: ' . $label);
        if ($value === '') return;
        $run = $document->createElementNS(self::WORD_NS, 'w:r');
        $text = $document->createElementNS(self::WORD_NS, 'w:t');
        $text->setAttributeNS('http://www.w3.org/XML/1998/namespace', 'xml:space', 'preserve');
        $text->appendChild($document->createTextNode($value));
        $run->appendChild($text);
        $paragraph->appendChild($run);
    }

    private function date(string $value): string
    {
        $timestamp = strtotime($value);
        return $timestamp === false ? '' : date('m/d/Y', $timestamp);
    }

    private function xpathLiteral(string $value): string
    {
        return "'" . str_replace("'", "',\"'\",'", $value) . "'";
    }
}
