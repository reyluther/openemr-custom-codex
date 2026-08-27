<?php

declare(strict_types=1);

namespace QSystem3\View;

use DateTimeImmutable;
use QSystem3\Domain\PriorityClass;
use QSystem3\Domain\QueueState;
use QSystem3\Security\Escaper;

final class SecretaryView
{
    private array $assignedLocations = [];
    private ?array $selectedLocation = null;

    public function setLocationContext(array $locations, ?array $selected): void
    {
        $this->assignedLocations = $locations;
        $this->selectedLocation = $selected;
    }

    public function dashboard(array $counts, array $rows, array $locations): string
    {
        $cards = [
            'Waiting' => $counts['waiting'],
            'Called' => $counts['called'],
            'No response' => $counts['no_response'],
            'Awaiting lab/X-ray' => $counts['awaiting_lab_xray'],
            'Returned from lab/X-ray' => $counts['lab_xray_returned'],
            'Pending registrations' => $counts['pending'],
            'Completed today' => $counts['completed_today'],
        ];
        $content = '<section class="page-heading"><div><p class="eyebrow">Secretary workspace</p><h1>Queue dashboard</h1>' .
            '<p>Current operational overview. No records are changed from this page.</p></div></section>';
        $message=trim((string)($_GET['message']??''));if($message!=='')$content.='<div class="notice" role="status">'.Escaper::html($message).'</div>';
        $content .= '<section class="metric-grid" aria-label="Queue totals">';
        foreach ($cards as $label => $value) {
            $content .= '<article class="metric-card"><span>' . Escaper::html($label) . '</span><strong>' . (int)$value . '</strong></article>';
        }
        $content .= '</section>';
        if ($locations === []) {
            $content .= $this->emptyState('Queue setup is not complete', 'No active clinic location is available yet. Queue and registration sections will appear after an administrator configures a location.');
        } else {
            $content .= '<section class="panel"><div class="panel-heading"><h2>Provider and location queues</h2>' .
                '<a class="button-link" href="/qsystem3/secretary/queues">View and filter queues</a></div>' .
                $this->queueTable($rows) . '</section>';
        }
        return $this->layout('Secretary dashboard', 'dashboard', $content);
    }

    public function queues(array $rows, array $locations, array $providers, array $filters): string
    {
        $content = '<section class="page-heading"><div><p class="eyebrow">Operational overview</p><h1>Provider and location queues</h1>' .
            '<p>Read-only queue status with bounded results.</p></div></section>';
        $content .= '<section class="panel"><form class="filter-grid" method="get" action="/qsystem3/secretary/queues">' .
            $this->select('provider', 'Provider', $providers, $filters['provider'] ?? '', 'id', static fn(array $row): string => trim(($row['fname'] ?? '') . ' ' . ($row['lname'] ?? ''))) .
            $this->enumSelect('state', 'Queue state', QueueState::all(), $filters['state'] ?? '') .
            $this->enumSelect('priority', 'Priority', PriorityClass::all(), $filters['priority'] ?? '') .
            '<label>Date<input type="date" name="date" value="' . Escaper::attribute($filters['date'] ?? '') . '"></label>' .
            '<label>Patient name or PID<input type="search" name="search" maxlength="80" value="' . Escaper::attribute($filters['search'] ?? '') . '"></label>' .
            '<div class="filter-actions"><button type="submit">Apply filters</button><a href="/qsystem3/secretary/queues">Clear</a></div></form></section>';
        $content .= $locations === []
            ? $this->emptyState('Queue setup is not complete', 'No active clinic location is configured.')
            : '<section class="panel"><h2>Queue entries</h2>' . $this->queueTable($rows) . '</section>';
        return $this->layout('Queue overview', 'queues', $content);
    }

    public function pending(array $rows, bool $hasLocations): string
    {
        $content = '<section class="page-heading"><div><p class="eyebrow">Registration</p><h1>Pending registrations</h1>' .
            '<p>Read-only overview; review actions are deferred to a later phase.</p></div></section>';
        if (!$hasLocations) {
            $content .= $this->emptyState('Queue setup is not complete', 'Pending registration workflows require an active clinic location.');
        } elseif ($rows === []) {
            $content .= $this->emptyState('No pending registrations', 'There are currently no registrations awaiting review.');
        } else {
            $content .= '<section class="panel"><div class="table-wrap"><table><thead><tr><th>Patient</th><th>PID</th><th>DOB</th><th>Provider</th><th>Location</th><th>Submitted</th><th>Status</th></tr></thead><tbody>';
            foreach ($rows as $row) {
                $content .= '<tr><td>' . Escaper::html($row['display_name_snapshot'] ?? '') . '</td><td>' . Escaper::html($row['patient_pid'] ?? 'Pending') . '</td>' .
                    '<td>' . Escaper::html($row['date_of_birth'] ?? '') . '</td><td>' . Escaper::html($this->providerName($row)) . '</td>' .
                    '<td>' . Escaper::html($row['location_name'] ?? '') . '</td><td>' . Escaper::html($row['submitted_at'] ?? '') . '</td>' .
                    '<td><span class="status-pill">' . Escaper::html($this->label((string)($row['status'] ?? ''))) . '</span></td></tr>';
            }
            $content .= '</tbody></table></div></section>';
        }
        return $this->layout('Pending registrations', 'pending', $content);
    }

    public function patientSearch(array $results, array $query, ?string $message = null): string
    {
        $content = '<section class="page-heading"><div><p class="eyebrow">OpenEMR directory</p><h1>Patient search</h1>' .
            '<p>Search by exact PID or DOB, or a constrained name prefix.</p></div></section>' .
            '<section class="panel"><form class="search-grid" method="get" action="/qsystem3/secretary/patients">' .
            '<label>PID<input inputmode="numeric" name="pid" value="' . Escaper::attribute($query['pid'] ?? '') . '"></label>' .
            '<label>First name<input name="first_name" minlength="2" maxlength="80" value="' . Escaper::attribute($query['first_name'] ?? '') . '"></label>' .
            '<label>Middle name<input name="middle_name" minlength="2" maxlength="80" value="' . Escaper::attribute($query['middle_name'] ?? '') . '"></label>' .
            '<label>Last name<input name="last_name" minlength="2" maxlength="80" value="' . Escaper::attribute($query['last_name'] ?? '') . '"></label>' .
            '<label>Date of birth<input type="date" name="dob" value="' . Escaper::attribute($query['dob'] ?? '') . '"></label>' .
            '<div class="filter-actions"><button type="submit">Search patients</button><a href="/qsystem3/secretary/patients">Clear</a></div></form></section>';
        if ($message !== null) {
            $content .= '<div class="notice" role="status">' . Escaper::html($message) . '</div>';
        }
        if ($results !== []) {
            $content .= '<section class="panel"><h2>Results</h2><div class="table-wrap"><table><thead><tr><th>Name</th><th>PID</th><th>DOB / age</th><th>Sex</th><th>City / state</th><th>Contact check</th><th></th></tr></thead><tbody>';
            foreach ($results as $row) {
                $content .= '<tr><td>' . Escaper::html($row['full_name']) . '</td><td>' . (int)$row['pid'] . '</td>' .
                    '<td>' . Escaper::html($row['date_of_birth'] ?? 'Not recorded') . ($row['age'] === null ? '' : ' · ' . (int)$row['age']) . '</td>' .
                    '<td>' . Escaper::html($row['sex']) . '</td><td>' . Escaper::html(trim($row['city'] . ', ' . $row['state'], ', ')) . '</td>' .
                    '<td>' . Escaper::html($row['phone']) . '</td><td><a class="table-link" href="/qsystem3/secretary/patient-summary?pid=' . (int)$row['pid'] . '">View summary</a></td></tr>';
            }
            $content .= '</tbody></table></div><p class="limit-note">Showing at most 25 matching patients.</p></section>';
        }
        return $this->layout('Patient search', 'patients', $content);
    }

    public function patientSummary(array $summary): string
    {
        $patient = $summary['identity'];
        $queue = $summary['queue'];
        $content = '<section class="page-heading"><div><p class="eyebrow">Restricted read-only record</p><h1>' . Escaper::html($patient['full_name']) . '</h1>' .
            '<p>PID ' . (int)$patient['pid'] . ' · Access to this summary is audited.</p></div><a class="button-link secondary" href="/qsystem3/secretary/patients">Back to search</a></section>';
        $content .= '<section class="detail-grid"><article class="panel"><h2>Identity and demographics</h2><dl>' .
            $this->detail('Date of birth', $patient['date_of_birth'] ?? 'Not recorded') .
            $this->detail('Age', $patient['age'] ?? 'Not available') .
            $this->detail('Sex', $patient['sex']) .
            $this->detail('Home phone', $patient['phone_home']) .
            $this->detail('Mobile phone', $patient['phone_cell']) .
            $this->detail('Address', trim(implode(', ', array_filter([$patient['street'], $patient['city'], $patient['state'], $patient['postal_code']])))) .
            $this->detail('Assigned provider', $patient['assigned_provider'] ?: 'Not assigned') . '</dl></article>';
        $content .= '<article class="panel"><h2>Current queue context</h2>';
        if ($queue === null) {
            $content .= '<p class="empty-inline">No qsystem3 queue history is available.</p>';
        } else {
            $content .= '<dl>' . $this->detail('State', $this->label((string)$queue['state'])) .
                $this->detail('Priority', $this->label((string)$queue['priority_class'])) .
                $this->detail('Senior', (int)$queue['senior_snapshot'] === 1 ? 'Yes' : 'No') .
                $this->detail('Provider', $this->providerName($queue)) .
                $this->detail('Location', $queue['location_name']) .
                $this->detail('Check-in', $queue['enqueued_at']) .
                $this->detail('Lab/X-ray', $queue['lab_returned_at'] ? 'Returned' : ($queue['lab_sent_at'] ? 'Awaiting return' : 'Not sent')) . '</dl>';
        }
        $content .= '</article></section>';
        $content .= '<section class="panel"><h2>Recent qsystem3 queue history</h2>';
        if ($summary['history'] === []) {
            $content .= '<p class="empty-inline">No queue events recorded.</p>';
        } else {
            $content .= '<ol class="timeline">';
            foreach ($summary['history'] as $event) {
                $content .= '<li><strong>' . Escaper::html($this->label($event['to_state'])) . '</strong><span>' . Escaper::html($event['occurred_at']) . '</span></li>';
            }
            $content .= '</ol>';
        }
        $content .= '</section><section class="notice clinical-omission"><h2>Clinical categories intentionally unavailable</h2>' .
            '<p>Encounter notes, laboratory results, radiology reports, medications, and documents are omitted in Phase 3A because this OpenEMR version does not provide a single reliable finalized-content and sensitivity rule across those categories for this restricted role.</p></section>';
        return $this->layout('Patient summary', 'patients', $content);
    }

    public function error(string $title, string $message): string
    {
        return $this->layout($title, '', '<section class="page-heading"><div><h1>' . Escaper::html($title) . '</h1><p>' . Escaper::html($message) . '</p></div></section>');
    }

    private function layout(string $title, string $active, string $content): string
    {
        $links = ['dashboard' => [$this->path(''), 'Dashboard'], 'queues' => [$this->path('/queues'), 'Queues'], 'pending' => [$this->path('/pending-admin'), 'Pending'], 'patients' => [$this->path('/patients'), 'Patient search']];
        $nav = '';
        foreach ($links as $key => [$href, $label]) {
            $nav .= '<a href="' . $href . '"' . ($active === $key ? ' aria-current="page" class="active"' : '') . '>' . $label . '</a>';
        }
        $location = '';
        if ($this->selectedLocation !== null) {
            $location = '<div class="notice"><strong>Clinic:</strong> ' . Escaper::html($this->selectedLocation['display_name']) . '</div>';
        }
        if (count($this->assignedLocations) > 1) {
            $location .= '<form method="post" action="/qsystem3/location/select" class="location-selector">' . \QSystem3\Security\Csrf::field() .
                '<label>Change clinic<select name="location_id">';
            foreach ($this->assignedLocations as $row) {
                $id = (int)$row['location_id'];
                $location .= '<option value="' . $id . '"' . ((int)($this->selectedLocation['location_id'] ?? 0) === $id ? ' selected' : '') . '>' . Escaper::html($row['display_name']) . '</option>';
            }
            $location .= '</select></label><input type="hidden" name="assignment_role" value="secretary"><button type="submit">Select</button></form>';
        }
        return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">' .
            '<title>' . Escaper::html($title) . ' · qsystem3</title><link rel="stylesheet" href="/qsystem3/public/assets/secretary.css"></head>' .
            '<body><a class="skip-link" href="#main-content">Skip to content</a><header class="app-header"><a class="brand" href="'.Escaper::attribute($this->path('')).'"><span>Q3</span><strong>Queue System</strong></a>' .
            '<nav aria-label="Secretary navigation">' . $nav . '</nav><div class="role-label">Secretary · Read only</div></header>' .
            '<main id="main-content" class="page-shell">' . $location . $content . '</main><footer>qsystem3 staff workspace · Patient-summary access is audited</footer>'.$this->autoRefresh($this->path('/revision')).'</body></html>';
    }

    private function autoRefresh(string$endpoint):string{return'<script src="/qsystem3/public/assets/queue-refresh.js" data-endpoint="'.Escaper::attribute($endpoint).'" defer></script>';}
    private function path(string$suffix):string{$code=$this->selectedLocation['location_code']??null;return'/qsystem3'.(is_string($code)&&$code!==''?'/'.$code:'').'/secretary'.$suffix;}

    private function queueTable(array $rows): string
    {
        if ($rows === []) {
            return $this->emptyState('No queue entries', 'No patients currently match this queue view.');
        }
        $html = '<div class="table-wrap"><table><thead><tr><th>Patient</th><th>PID</th><th>Age</th><th>Priority</th><th>State</th><th>Provider</th><th>Location</th><th>Arrived</th><th>Waiting</th><th>Lab/X-ray</th></tr></thead><tbody>';
        foreach ($rows as $row) {
            $age = $this->age($row['date_of_birth_snapshot'] ?? null);
            $html .= '<tr><td><a class="table-link" href="' . Escaper::attribute($this->path('/patient-summary')) . '?pid=' . (int)$row['patient_pid'] . '">' . Escaper::html($row['display_name_snapshot']) . '</a>' . $this->asrLink($row) .
                ((int)$row['senior_snapshot'] === 1 ? '<span class="senior-badge">Senior</span>' : '') . '</td><td>' . (int)$row['patient_pid'] . '</td>' .
                '<td>' . ($age ?? '—') . '</td><td>' . Escaper::html($this->label((string)$row['priority_class'])) . '</td>' .
                '<td><span class="status-pill">' . Escaper::html($this->label((string)$row['state'])) . '</span></td>' .
                '<td>' . Escaper::html($this->providerName($row)) . '</td><td>' . Escaper::html($row['location_name']) . '</td>' .
                '<td>' . Escaper::html($row['enqueued_at']) . '</td><td>' . max(0, (int)($row['waiting_minutes'] ?? 0)) . ' min</td>' .
                '<td>' . ($row['lab_returned_at'] ? '<span class="return-badge">Returned</span>' : ((string)$row['state']==='awaiting_lab_xray'?$this->labReturn($row):'—')) . '</td></tr>';
        }
        return $html . '</tbody></table></div><p class="limit-note">Up to 50 entries per page. Queue history is never deleted by this view.</p>';
    }

    private function labReturn(array$row):string{return'<form method="post" action="/qsystem3/secretary/return-lab">'.\QSystem3\Security\Csrf::field().'<input type="hidden" name="queue_id" value="'.(int)$row['id'].'"><input type="hidden" name="version" value="'.(int)$row['version'].'"><button type="submit">Return to Doctor Queue</button></form>';}
    private function asrLink(array$row):string{return($this->selectedLocation['location_code']??'')==='dvmc'&&($row['state']??'')==='sent_to_asc'?'<a class="button-link" target="_blank" rel="noopener" href="'.Escaper::attribute($this->path('/asr')).'?queue_id='.(int)$row['id'].'">Print ASR</a>':'';}

    private function emptyState(string $title, string $message): string
    {
        return '<section class="empty-state"><div aria-hidden="true">i</div><h2>' . Escaper::html($title) . '</h2><p>' . Escaper::html($message) . '</p></section>';
    }

    private function detail(string $term, mixed $value): string
    {
        return '<div><dt>' . Escaper::html($term) . '</dt><dd>' . Escaper::html($value === '' ? 'Not recorded' : $value) . '</dd></div>';
    }

    private function label(string $value): string
    {
        return ucwords(str_replace('_', ' ', $value));
    }

    private function providerName(array $row): string
    {
        return trim((string)($row['provider_fname'] ?? '') . ' ' . (string)($row['provider_lname'] ?? '')) ?: 'Not assigned';
    }

    private function age(mixed $dob): ?int
    {
        if (!is_string($dob) || $dob === '') {
            return null;
        }
        try {
            return (new DateTimeImmutable($dob))->diff(new DateTimeImmutable('today'))->y;
        } catch (\Throwable) {
            return null;
        }
    }

    private function enumSelect(string $name, string $label, array $options, string $selected): string
    {
        $rows = array_map(static fn(string $value): array => ['value' => $value, 'label' => ucwords(str_replace('_', ' ', $value))], $options);
        return $this->select($name, $label, $rows, $selected, 'value', static fn(array $row): string => $row['label']);
    }

    private function select(string $name, string $label, array $rows, mixed $selected, string $valueKey, callable $labeler): string
    {
        $html = '<label>' . Escaper::html($label) . '<select name="' . Escaper::attribute($name) . '"><option value="">All</option>';
        foreach ($rows as $row) {
            $value = (string)$row[$valueKey];
            $html .= '<option value="' . Escaper::attribute($value) . '"' . ((string)$selected === $value ? ' selected' : '') . '>' . Escaper::html($labeler($row)) . '</option>';
        }
        return $html . '</select></label>';
    }
}
