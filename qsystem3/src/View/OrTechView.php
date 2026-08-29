<?php

declare(strict_types=1);

namespace QSystem3\View;

use QSystem3\Security\Csrf;
use QSystem3\Security\Escaper;

final class OrTechView
{
    public function form(array $record, array $anesthesiologists, array $orStaff, string $action): string
    {
        $name = trim(implode(' ', array_filter([(string)($record['fname'] ?? ''), (string)($record['mname'] ?? ''), (string)($record['lname'] ?? '')])));
        $ageSex = trim((string)($record['age'] ?? '') . ((string)($record['sex'] ?? '') === '' ? '' : ' / ' . (string)$record['sex']));
        $values = [
            'hospital_number' => (string)$record['patient_pid'], 'date' => $this->date((string)($record['asc_transferred_at'] ?? '')),
            'patient_name' => $name, 'birthdate' => $this->date((string)($record['date_of_birth'] ?? '')), 'age_sex' => $ageSex,
            'civil_status' => (string)($record['marital_status'] ?? ''), 'surgeon' => (string)($record['provider_name'] ?? ''),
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
            ['findings','Findings',null],['rvs_code','RVS code',null],['first_case_rate','1st case rate',null],['second_case_rate','2nd case rate',null],
            ['operative_technique','Operative technique',null],
        ];
        $html = '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Prepare OR Tech form</title><link rel="stylesheet" href="/qsystem3/public/assets/secretary.css"><link rel="stylesheet" href="/qsystem3/public/assets/or-tech.css"></head><body><main class="page-shell"><section class="page-heading"><div><p class="eyebrow">Ambulatory Surgical Center</p><h1>Prepare OR Tech form</h1><p>Click either case-rate field to search Annex B by description or RVS code.</p></div></section><section class="panel"><form method="post" action="'.Escaper::attribute($action).'">'.Csrf::field().'<input type="hidden" name="queue_id" value="'.(int)$record['queue_id'].'"><div class="form-grid">';
        foreach ($fields as [$key,$label,$list]) {
            $long = in_array($key, ['procedure_name','preoperative_diagnosis','postoperative_diagnosis','findings','operative_technique'], true);
            $attrs = isset($list) ? ' list="'.Escaper::attribute($list).'"' : '';
            if (in_array($key, ['first_case_rate','second_case_rate'], true)) $attrs .= ' readonly data-case-rate="'.($key === 'first_case_rate' ? 'first' : 'second').'" aria-haspopup="dialog"';
            $html .= '<label'.($long?' class="full-width"':'').'>'.Escaper::html($label).($long?'<textarea name="'.Escaper::attribute($key).'" maxlength="2000" rows="3">'.Escaper::html($values[$key]).'</textarea>':'<input name="'.Escaper::attribute($key).'" maxlength="120" value="'.Escaper::attribute($values[$key]).'"'.$attrs.'>').'</label>';
        }
        $html .= '</div><div class="procedure-search" data-procedure-picker hidden><div class="picker-heading"><strong data-picker-title>Select procedure</strong><button type="button" class="button-link secondary" data-picker-close>Close</button></div><label>Procedure description or RVS code<input type="search" autocomplete="off" data-procedure-search data-endpoint="/qsystem3/dvmc/asc/procedures" placeholder="Search description or enter an RVS code"></label><div class="procedure-results" data-procedure-results hidden></div></div>'.$this->datalist('anesthesiologists',$anesthesiologists).$this->datalist('or-staff',$orStaff).'<button type="submit">Create OR Tech DOCX</button></form></section></main><script src="/qsystem3/public/assets/or-tech.js" defer></script></body></html>';
        return $html;
    }

    private function datalist(string $id, array $names): string
    {
        $html = '<datalist id="'.Escaper::attribute($id).'">';
        foreach ($names as $name) $html .= '<option value="'.Escaper::attribute((string)$name).'">';
        return $html.'</datalist>';
    }

    private function date(string $value): string
    {
        $timestamp = strtotime($value);
        return $timestamp === false ? '' : date('m/d/Y', $timestamp);
    }
}
