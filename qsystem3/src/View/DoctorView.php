<?php

declare(strict_types=1);

namespace QSystem3\View;

use DateTimeImmutable;
use QSystem3\Security\Csrf;
use QSystem3\Security\Escaper;

final class DoctorView
{
    private ?string$locationCode=null;
    public function dashboard(array $counts,?array $current,array $waiting,array $noResponse,array $lab,array $completed,array $asc,array $locations,array $selected,bool $showAdmin=false):string
    {
        $this->locationCode=isset($selected['location_code'])?(string)$selected['location_code']:null;
        $cards=['Waiting'=>'waiting','Current'=>'called','No response'=>'no_response','Awaiting lab/X-ray'=>'awaiting_lab_xray','Lab/X-ray returned'=>'lab_xray_returned','Completed today'=>'completed_today','ASC transfers'=>'sent_to_asc'];$html='<section class="page-heading"><div><p class="eyebrow">Provider workspace</p><h1>Doctor queue</h1><p>Active clinic: <strong>'.Escaper::html($selected['display_name']).'</strong></p></div>'.$this->selector($locations,$selected).'</section>';
        $message=trim((string)($_GET['message']??''));if($message!=='')$html.='<div class="notice" role="status">'.Escaper::html($message).'</div>';
        $html.='<section class="metric-grid">';foreach($cards as $label=>$key)$html.='<article class="metric-card"><span>'.Escaper::html($label).'</span><strong>'.(int)($counts[$key]??0).'</strong></article>';$html.='</section>';
        $html.='<section class="panel current-patient"><div class="panel-heading"><h2>Current patient</h2><form method="post" action="/qsystem3/doctor/call-next">'.Csrf::field().'<button type="submit" class="primary-action">Call Next</button></form></div>'.($current?$this->patientCard($current,true):'<p class="empty-inline">No patient is currently called.</p>').'</section>';
        $html.=$this->table('Waiting queue',$waiting,true,true).$this->table('No response — review before requeueing',$noResponse,true).$this->table('Awaiting laboratory/X-ray',$lab,false).$this->table('Recently completed',$completed,false).$this->table('Recently sent to ASC',$asc,false);
        return $this->layout('Doctor queue','queue',$html,$showAdmin);
    }

    public function history(array $rows,array $filters,array $locations,array $selected,bool $showAdmin=false):string
    {
        $this->locationCode=isset($selected['location_code'])?(string)$selected['location_code']:null;
        $form='<section class="page-heading"><div><p class="eyebrow">Provider workspace</p><h1>Queue history</h1><p>Active clinic: <strong>'.Escaper::html($selected['display_name']).'</strong></p></div>'.$this->selector($locations,$selected).'</section><section class="panel"><form method="get" action="/qsystem3/doctor/history" class="filter-grid"><label>Date<input type="date" name="date" value="'.Escaper::attribute($filters['date']??'').'"></label><label>State<input name="state" maxlength="40" value="'.Escaper::attribute($filters['state']??'').'"></label><label>Event type<input name="event" maxlength="64" value="'.Escaper::attribute($filters['event']??'').'"></label><label>PID or name<input name="search" maxlength="80" value="'.Escaper::attribute($filters['search']??'').'"></label><button type="submit">Filter history</button></form></section>';
        return $this->layout('Doctor history','history',$form.$this->historyTable($rows),$showAdmin);
    }

    public function noLocation(array $locations):string{return $this->layout('No clinic assigned','', '<section class="empty-state"><h1>No clinic location assigned</h1><p>Your active provider assignments do not include a selectable clinic.</p>'.(count($locations)>1?$this->selector($locations,null):'').'</section>');}

    private function patientCard(array $r,bool $actions):string
    {
        $html='<div class="patient-card"><div><strong>'.Escaper::html($r['display_name_snapshot']).'</strong> · PID '.(int)$r['patient_pid'].$this->badges($r).'<p>Age '.$this->age($r['date_of_birth_snapshot']??null).' · arrived '.Escaper::html($r['enqueued_at']).' · '.max(0,(int)$r['waiting_minutes']).' min waiting · attempts '.(int)$r['call_attempt_count'].'</p></div>';
        if($actions)$html.=$this->actions($r);return$html.'</div>';
    }

    private function table(string $title,array $rows,bool $actions,bool $reorder=false):string
    {
        $html='<section class="panel"><h2>'.Escaper::html($title).'</h2>';if($rows===[])return$html.'<p class="empty-inline">No patients in this section.</p></section>';$html.='<div class="table-wrap"><table><thead><tr><th>Patient</th><th>Arrival/wait</th><th>Priority/state</th><th>Attempts</th><th>Actions</th></tr></thead><tbody>';foreach($rows as$i=>$r)$html.='<tr><td><strong>'.Escaper::html($r['display_name_snapshot']).'</strong>'.$this->asrLink($r).'<br>PID '.(int)$r['patient_pid'].' · age '.$this->age($r['date_of_birth_snapshot']??null).$this->badges($r).'</td><td>'.Escaper::html($r['enqueued_at']).'<br>'.max(0,(int)$r['waiting_minutes']).' min</td><td>'.Escaper::html($this->label($r['priority_class'])).'<br>'.Escaper::html($this->label($r['state'])).'</td><td>'.(int)$r['call_attempt_count'].'</td><td>'.($actions?$this->actions($r,$reorder&&$i>0,$reorder&&$i<count($rows)-1):$this->recordLink($r)).'</td></tr>';return$html.'</tbody></table></div></section>';
    }

    private function historyTable(array $rows):string
    {
        $html='<section class="panel"><h2>Bounded history</h2>';if($rows===[])return$html.'<p class="empty-inline">No matching events.</p></section>';$html.='<div class="table-wrap"><table><thead><tr><th>Time</th><th>Patient</th><th>Event</th><th>Transition</th><th>Administrative reason</th><th></th></tr></thead><tbody>';foreach($rows as$r){$html.='<tr><td>'.Escaper::html($r['occurred_at']).'</td><td>'.Escaper::html($r['display_name_snapshot']).'<br>PID '.(int)$r['patient_pid'].'</td><td>'.Escaper::html($this->label($r['event_type'])).'</td><td>'.Escaper::html($this->label((string)($r['from_state']??''))).' → '.Escaper::html($this->label($r['to_state'])).'</td><td>'.Escaper::html($r['reason']??'').'</td><td>'.$this->recordLink($r).'</td></tr>';}return$html.'</tbody></table></div><p class="limit-note">Showing at most 100 immutable events for this provider and clinic.</p></section>';
    }

    private function actions(array $r,bool $moveUp=false,bool $moveDown=false):string
    {
        $state=(string)$r['state'];$forms=$this->recordLink($r);if($moveUp)$forms.=$this->reorder($r,'up','Move Up');if($moveDown)$forms.=$this->reorder($r,'down','Move Down');if($state==='called'){$forms.=$this->post('no-response',$r,'No Response').$this->post('complete',$r,'Complete');}
        if($state==='no_response')$forms.=$this->post('requeue',$r,'Requeue');if(in_array($state,['waiting','called'],true)){$forms.='<details><summary>Send to Lab/X-ray</summary><form method="post" action="/qsystem3/doctor/send-lab">'.Csrf::field().$this->ids($r).'<label>Category<select name="category"><option value="laboratory">Laboratory</option><option value="xray">X-ray</option></select></label><label>Administrative label<input name="label" maxlength="120"></label><button type="submit">Confirm send</button></form></details><details><summary>Send to ASC</summary><form method="post" action="/qsystem3/doctor/send-asc">'.Csrf::field().$this->ids($r).'<label>Procedure name<input name="procedure_name" required maxlength="150"></label><label>Special instructions for ASC<textarea name="notes" maxlength="500"></textarea></label><button type="submit">Confirm ASC transfer</button></form></details>';}
        return'<div class="queue-actions">'.$forms.'</div>';
    }
    private function post(string $route,array $r,string $label):string{return'<form method="post" action="/qsystem3/doctor/'.$route.'">'.Csrf::field().$this->ids($r).'<button type="submit">'.Escaper::html($label).'</button></form>';}
    private function reorder(array$r,string$direction,string$label):string{return'<form method="post" action="/qsystem3/doctor/reorder">'.Csrf::field().$this->ids($r).'<input type="hidden" name="direction" value="'.$direction.'"><button type="submit">'.Escaper::html($label).'</button></form>';}
    private function ids(array $r):string{return'<input type="hidden" name="queue_id" value="'.(int)$r['id'].'"><input type="hidden" name="version" value="'.(int)$r['version'].'">';}
    private function recordLink(array $r):string{return'<a class="button-link secondary" target="_blank" rel="noopener" href="/qsystem3/doctor/patient-record?queue_id='.(int)$r['id'].'">Open Patient Record</a>';}
    private function asrLink(array$r):string{return$this->locationCode==='dvmc'&&($r['state']??'')==='sent_to_asc'?'<a class="button-link" target="_blank" rel="noopener" href="'.$this->path('/asr').'?queue_id='.(int)$r['id'].'">Print ASR</a>':'';}
    private function selector(array $rows,?array $selected):string{$h='<form method="post" action="/qsystem3/location/select" class="location-selector">'.Csrf::field().'<input type="hidden" name="assignment_role" value="provider"><label>Clinic<select name="location_id">';foreach($rows as$r){$id=(int)$r['location_id'];$h.='<option value="'.$id.'"'.((int)($selected['location_id']??0)===$id?' selected':'').'>'.Escaper::html($r['display_name']).'</option>';}return$h.'</select></label><button type="submit">Switch clinic</button></form>';}
    private function badges(array$r):string{return((int)($r['senior_snapshot']??0)===1?' <span class="senior-badge">Senior</span>':'').(!empty($r['lab_returned_at'])?' <span class="return-badge">Lab/X-ray returned</span>':'');}
    private function age(mixed$d):string{if(!is_string($d)||$d==='')return'—';try{return(string)(new DateTimeImmutable($d))->diff(new DateTimeImmutable('today'))->y;}catch(\Throwable){return'—';}}
    private function label(string$v):string{return ucwords(str_replace('_',' ',$v));}
    private function layout(string$title,string$active,string$content,bool$showAdmin=false):string{$admin=$showAdmin?'<a class="button-link" href="/qsystem3/admin/locations" target="_blank" rel="noopener">Admin</a>':'';$base=$this->path('');return'<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>'.Escaper::html($title).' · qsystem3</title><link rel="stylesheet" href="/qsystem3/public/assets/secretary.css"></head><body><a class="skip-link" href="#main-content">Skip to content</a><header class="app-header"><a class="brand" href="'.Escaper::attribute($base).'"><span>Q3</span><strong>Queue System</strong></a><nav><a href="'.Escaper::attribute($base).'"'.($active==='queue'?' class="active"':'').'>Queue</a><a href="'.Escaper::attribute($this->path('/history')).'"'.($active==='history'?' class="active"':'').'>History</a>'.$admin.'</nav><div class="role-label">Doctor</div></header><main id="main-content" class="page-shell">'.$content.'</main>'.$this->autoRefresh($this->path('/revision')).'</body></html>';}
    private function autoRefresh(string$endpoint):string{return'<script src="/qsystem3/public/assets/queue-refresh.js" data-endpoint="'.Escaper::attribute($endpoint).'" defer></script>';}
    private function path(string$suffix):string{return'/qsystem3'.($this->locationCode!==null?'/'.$this->locationCode:'').'/doctor'.$suffix;}
}
