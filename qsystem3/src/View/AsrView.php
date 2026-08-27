<?php

declare(strict_types=1);

namespace QSystem3\View;

use QSystem3\Security\Escaper;

final class AsrView
{
    public function document(array $record): string
    {
        $procedure = (string)($record['procedure_name'] ?? '');
        $instructions = (string)($record['special_instructions'] ?? '');
        return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Ambulatory Surgical Record · PID ' . (int)$record['patient_pid'] . '</title><link rel="stylesheet" href="/qsystem3/public/assets/asr.css"></head><body>'
            . '<div class="print-toolbar"><p>Edit the fields below, then print the completed record.</p><button type="button" onclick="window.print()">Print ASR</button></div>'
            . '<main class="asr-sheet"><header class="document-header"><div class="facility"><strong>DE VERA MEDICAL CENTER, INC.</strong><span>Ambulatory Surgical Center</span></div><div class="document-meta"><label>Document No.<input value="DVMC-ASC-04-02"></label><label>Revision No.<input value="01"></label><label>Effective Date<input type="date"></label></div><h1>AMBULATORY SURGICAL RECORD</h1></header>'
            . '<section class="demographics form-grid">'
            . $this->field('Last name', $record['lname'] ?? '', 'span-2') . $this->field('First name', $record['fname'] ?? '', 'span-2') . $this->field('Middle name', $record['mname'] ?? '', 'span-2') . $this->field('Hospital No.', (string)(int)$record['patient_pid'], 'span-2')
            . $this->field('Address', $record['address'] ?? '', 'span-5') . $this->field('Contact No.', $record['contact_number'] ?? '', 'span-2') . $this->choice('Type', ['New', 'Previous'], $record['patient_type'] ?? '', 'span-1')
            . $this->field('Age', $record['age'] ?? '', 'span-1') . $this->field('Sex', $record['sex'] ?? '', 'span-1') . $this->field('Civil Status', $record['marital_status'] ?? '', 'span-2') . $this->field('Weight (kg)', '', 'span-1') . $this->field('Height', '', 'span-1') . $this->field('Date of Birth', $record['date_of_birth'] ?? '', 'span-2', 'date')
            . $this->field('BP', '', 'span-1') . $this->field('HR', '', 'span-1') . $this->field('RR', '', 'span-1') . $this->field('Temp. °C', '', 'span-1') . $this->field('Date', date('Y-m-d'), 'span-2', 'date') . $this->field('Time', date('H:i'), 'span-2', 'time')
            . $this->field('Chief Complaint', '', 'span-5') . $this->field('Allergies', '', 'span-3') . '</section>'
            . $this->sectionTitle('History')
            . '<section class="narrative-grid">' . $this->area('History of Present Illness', '', 4) . $this->area('Pertinent Past Medical History', '', 3) . $this->area('Pertinent Family History', '', 3) . $this->area('OB/Gyn History', '', 3) . '</section>'
            . $this->sectionTitle('Physical Assessment')
            . '<section class="assessment">'
            . $this->assessment('GS', ['Awake and alert', 'Altered sensorium', 'Other'])
            . $this->assessment('HEENT', ['Essentially normal', 'Abnormal pupillary reaction', 'Cervical lymphadenopathy', 'Dry mucus membrane', 'Icteric sclerae', 'Pale conjunctivae', 'Sunken eyeballs', 'Other'])
            . $this->assessment('Chest / Lungs', ['Essentially normal', 'Asymmetrical chest expansion', 'Decreased breath sounds', 'Wheezes', 'Lump/s over breast(s)', 'Rales/crackles/rhonchi', 'Intercostal retraction', 'Other'])
            . $this->assessment('CVS', ['Essentially normal', 'Displaced apex beat', 'Heaves and/or thrills', 'Pericardial bulge', 'Irregular rhythm', 'Muffled heart sounds', 'Murmur', 'Other'])
            . $this->assessment('Abdomen', ['Essentially normal', 'Rigid', 'Tender', 'Hyperactive bowel sounds', 'Palpable mass(es)', 'Tympanitic/dull', 'Uterine contraction', 'Other'])
            . $this->assessment('GU / IE', ['Essentially normal', 'Blood-stain on exam finger', 'Cervical dilatation', 'Abnormal discharge', 'Other'])
            . $this->assessment('Skin / Ext', ['Essentially normal', 'Clubbing', 'Cold clammy skin', 'Cyanosis/mottled skin', 'Edema/swelling', 'Decreased mobility', 'Pale nailbeds', 'Poor skin turgor', 'Rashes/petechiae', 'Weak pulses', 'Other'])
            . $this->assessment('NE', ['Essentially normal', 'Abnormal gait', 'Abnormal position sense', 'Abnormal/decreased sensation', 'Abnormal reflex(es)', 'Poor/altered memory', 'Poor muscle tone/strength', 'Poor coordination', 'Other'])
            . '</section>'
            . '<section class="impression-signature">' . $this->area('Clinical Impression', $procedure, 3) . '<div class="signature"><input value="' . Escaper::attribute($record['provider_name'] ?? '') . '"><span>Signature over Printed Name<br>Physician</span></div></section>'
            . '<section class="orders"><div><h2>Doctor’s Order / Plan of Management</h2>' . $this->area('', trim($procedure . ($instructions === '' ? '' : "\n" . $instructions)), 14) . '</div><div><h2>OPD or Nurse’s Notes</h2>' . $this->area('', '', 14) . '</div></section>'
            . '<footer class="document-footer"><label>MD<input value="' . Escaper::attribute($record['provider_name'] ?? '') . '"></label><em>This is a computer generated form. No stamp needed.</em></footer>'
            . '</main></body></html>';
    }

    private function field(string $label, mixed $value, string $class, string $type = 'text'): string
    {
        return '<label class="field ' . $class . '"><span>' . Escaper::html($label) . '</span><input type="' . Escaper::attribute($type) . '" value="' . Escaper::attribute((string)$value) . '"></label>';
    }

    private function choice(string $label, array $choices, string $selected, string $class): string
    {
        $html = '<fieldset class="field choice ' . $class . '"><legend>' . Escaper::html($label) . '</legend>';
        foreach ($choices as $choice) $html .= '<label><input type="radio" name="patient_type"' . ($choice === $selected ? ' checked' : '') . '> ' . Escaper::html($choice) . '</label>';
        return $html . '</fieldset>';
    }

    private function area(string $label, string $value, int $rows): string
    {
        return '<label class="area">' . ($label === '' ? '' : '<span>' . Escaper::html($label) . '</span>') . '<textarea rows="' . $rows . '">' . Escaper::html($value) . '</textarea></label>';
    }

    private function assessment(string $label, array $items): string
    {
        $html = '<fieldset><legend>' . Escaper::html($label) . '</legend><div>';
        foreach ($items as $item) $html .= '<label><input type="checkbox"> ' . Escaper::html($item) . '</label>';
        return $html . '</div><label class="other-line">Findings / details <input></label></fieldset>';
    }

    private function sectionTitle(string $title): string
    {
        return '<h2 class="section-title">' . Escaper::html($title) . '</h2>';
    }
}
