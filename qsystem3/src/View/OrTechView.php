<?php

declare(strict_types=1);

namespace QSystem3\View;

use QSystem3\Security\Csrf;
use QSystem3\Security\Escaper;
use QSystem3\Service\OrTechDemographicFormatter;

final class OrTechView
{
    public function form(array $record, array $anesthesiologists, array $orStaff, string $action, array $techniqueTemplates = []): string
    {
        $orStaffDeleteAction = preg_replace('#/or-tech$#', '/or-staff/delete', $action) ?: '/qsystem3/dvmc/asc/or-staff/delete';
        $anesthesiologistDeleteAction = preg_replace('#/or-tech$#', '/anesthesiologists/delete', $action) ?: '/qsystem3/dvmc/asc/anesthesiologists/delete';
        $techniqueSaveAction = preg_replace('#/or-tech$#', '/operative-techniques/save', $action) ?: '/qsystem3/dvmc/asc/operative-techniques/save';
        $techniqueDeleteAction = preg_replace('#/or-tech$#', '/operative-techniques/delete', $action) ?: '/qsystem3/dvmc/asc/operative-techniques/delete';
        $formatter = new OrTechDemographicFormatter();
        $values = [
            'hospital_number' => '', 'date' => $this->date((string)($record['asc_transferred_at'] ?? '')),
            'patient_name' => $formatter->name($record), 'birthdate' => $this->date((string)($record['date_of_birth'] ?? '')), 'age_sex' => $formatter->ageSex($record),
            'civil_status' => $formatter->civilStatus($record), 'surgeon' => (string)($record['provider_name'] ?? ''),
            'assist' => '', 'anesthesiologist' => '', 'scrub' => '', 'anesthesia_used' => '', 'circulating' => '',
            'time_started' => '', 'time_ended' => '', 'procedure_name' => (string)($record['procedure_name'] ?? ''),
            'preoperative_diagnosis' => '', 'postoperative_diagnosis' => '', 'findings' => '', 'operative_technique' => '',
            'rvs_code' => '', 'first_case_rate' => '', 'second_case_rate' => '',
        ];
        $fields = [
            ['hospital_number','Hospital No.',null],['date','Date',null],['patient_name','Name',null],['birthdate','Birthdate',null],['age_sex','Age/Sex',null],['civil_status','CS',null],
            ['surgeon','Surgeon',null],['assist','Assist','or-staff'],['anesthesiologist','Anesthesiologist','anesthesiologists'],['scrub','Scrub','or-staff'],
            ['anesthesia_used','Anesthesia used',null],['circulating','Circulating','or-staff'],['time_started','Time Started',null],['time_ended','Time Ended',null],
            ['procedure_name','Procedure Done/Operation',null],['preoperative_diagnosis','Pre-operative Diagnosis',null],['postoperative_diagnosis','Post-operative Diagnosis',null],
            ['findings','Findings',null],['first_case_rate','1st case rate',null],['second_case_rate','2nd case rate',null],
            ['operative_technique','Operative technique',null],
        ];
        $html = '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Prepare OR Tech form</title><link rel="stylesheet" href="/qsystem3/public/assets/secretary.css"><link rel="stylesheet" href="/qsystem3/public/assets/or-tech.css?v=7"></head><body><main class="page-shell"><section class="page-heading"><div><p class="eyebrow">Ambulatory Surgical Center</p><h1>Prepare OR Tech form</h1><p>Click either case-rate field to select its RVS code from Annex B.</p></div></section><section class="panel"><form method="post" action="'.Escaper::attribute($action).'">'.Csrf::field().'<input type="hidden" name="queue_id" value="'.(int)$record['queue_id'].'"><input type="hidden" name="rvs_code" value=""><div class="form-grid">';
        foreach ($fields as [$key,$label,$list]) {
            $long = in_array($key, ['procedure_name','preoperative_diagnosis','postoperative_diagnosis','findings','operative_technique'], true);
            $attrs = isset($list) ? ' list="'.Escaper::attribute($list).'"' : '';
            if (in_array($key, ['first_case_rate','second_case_rate'], true)) $attrs .= ' readonly data-case-rate="'.($key === 'first_case_rate' ? 'first' : 'second').'" aria-haspopup="dialog"';
            if (in_array($key, ['assist', 'anesthesiologist', 'scrub', 'circulating'], true)) {
                $category = $key === 'anesthesiologist' ? 'anesthesiologist' : 'or-staff';
                $names = $key === 'anesthesiologist' ? $anesthesiologists : $orStaff;
                $deleteEndpoint = $category === 'or-staff' ? $orStaffDeleteAction : $anesthesiologistDeleteAction;
                $html .= '<label>'.Escaper::html($label).'<div class="name-combobox" data-name-combobox="'.Escaper::attribute($category).'" data-delete-endpoint="'.Escaper::attribute($deleteEndpoint).'"><input name="'.Escaper::attribute($key).'" maxlength="120" value="" autocomplete="off" aria-haspopup="listbox" aria-expanded="false"><div class="name-options" data-name-options role="listbox" hidden>'.$this->nameOptions($names, true).'</div></div></label>';
                continue;
            }
            if ($key === 'operative_technique') {
                $html .= '<div class="full-width"><label>'.Escaper::html($label).'<textarea name="operative_technique" maxlength="2000" rows="5"></textarea></label><div class="technique-actions"><button type="button" class="button-link secondary" data-template-save>Save as template</button><button type="button" class="button-link secondary" data-template-browse>Browse templates</button></div></div>';
                continue;
            }
            $html .= '<label'.($long?' class="full-width"':'').'>'.Escaper::html($label).($long?'<textarea name="'.Escaper::attribute($key).'" maxlength="2000" rows="3">'.Escaper::html($values[$key]).'</textarea>':'<input name="'.Escaper::attribute($key).'" maxlength="120" value="'.Escaper::attribute($values[$key]).'"'.$attrs.'>').'</label>';
        }
        $html .= '</div><fieldset class="case-choice"><legend>Case classification</legend><label><input type="radio" name="case_type" value="major"> Major Case</label><label><input type="radio" name="case_type" value="minor"> Minor Case</label></fieldset><div class="template-backdrop" data-template-dialog data-save-endpoint="'.Escaper::attribute($techniqueSaveAction).'" data-delete-endpoint="'.Escaper::attribute($techniqueDeleteAction).'" hidden role="dialog" aria-modal="true" aria-labelledby="template-title"><div class="template-panel"><div class="picker-heading"><strong id="template-title">Operative Technique templates</strong><button type="button" class="button-link secondary" data-template-close>Close</button></div><div class="template-list" data-template-list>'.$this->techniqueTemplates($techniqueTemplates).'</div></div></div><div class="procedure-picker-backdrop" data-procedure-picker hidden role="dialog" aria-modal="true" aria-labelledby="procedure-picker-title"><div class="procedure-search"><div class="picker-heading"><strong id="procedure-picker-title" data-picker-title>Select procedure</strong><button type="button" class="button-link secondary" data-picker-close>Close</button></div><label>Procedure description or RVS code<input type="search" autocomplete="off" data-procedure-search data-endpoint="/qsystem3/dvmc/asc/procedures" placeholder="Search description or enter an RVS code"></label><div class="procedure-results" data-procedure-results hidden></div></div></div><button type="submit">Create OR Tech DOCX</button></form></section></main><script src="/qsystem3/public/assets/or-tech.js?v=7" defer></script></body></html>';
        return $html;
    }

    private function nameOptions(array $names, bool $deletable = false): string
    {
        $html = '';
        foreach ($names as $name) {
            $value = (string)$name;
            $option = '<button type="button" class="name-option" role="option" data-name-option="'.Escaper::attribute($value).'">'.Escaper::html($value).'</button>';
            $html .= $deletable ? '<div class="name-option-row">'.$option.'<button type="button" class="name-delete" data-delete-name="'.Escaper::attribute($value).'" aria-label="Delete '.Escaper::attribute($value).'" title="Delete name">×</button></div>' : $option;
        }
        return $html;
    }

    private function techniqueTemplates(array $templates): string
    {
        $html = '';
        foreach ($templates as $template) {
            $id = (int)($template['id'] ?? 0);
            if ($id < 1) continue;
            $title = (string)($template['title'] ?? '');
            $text = (string)($template['technique_text'] ?? '');
            $html .= '<div class="template-row" data-template-id="'.$id.'" data-template-text="'.Escaper::attribute($text).'"><button type="button" class="template-open" data-template-open>'.Escaper::html($title).'</button><button type="button" class="name-delete" data-template-delete aria-label="Delete '.Escaper::attribute($title).'" title="Delete template">×</button></div>';
        }
        return $html;
    }

    private function date(string $value): string
    {
        $timestamp = strtotime($value);
        return $timestamp === false ? '' : date('n/j/y', $timestamp);
    }
}
