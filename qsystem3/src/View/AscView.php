<?php

declare(strict_types=1);

namespace QSystem3\View;

use QSystem3\Security\Csrf;
use QSystem3\Security\Escaper;

final class AscView
{
    private ?string $locationCode = null;

    public function dashboard(array $patients, array $locations, array $selected): string
    {
        $this->locationCode = (string)$selected['location_code'];
        $content = '<section class="page-heading"><div><p class="eyebrow">Ambulatory Surgical Center</p><h1>ASC patient list</h1><p>Clinic: <strong>' . Escaper::html($selected['display_name']) . '</strong></p></div>' . $this->selector($locations, $selected) . '</section>';
        $content .= '<section class="panel"><div class="panel-heading"><h2>Patients sent for surgery</h2><span class="count-badge">' . count($patients) . ' pending</span></div>';
        if ($patients === []) {
            $content .= '<p class="empty-inline">No patients are currently awaiting ASC care.</p>';
        } else {
            $content .= '<div class="asc-grid">';
            foreach ($patients as $patient) {
                $provider = trim((string)($patient['provider_fname'] ?? '') . ' ' . (string)($patient['provider_lname'] ?? ''));
                $notes = trim((string)($patient['notes'] ?? ''));
                $content .= '<article class="patient-card asc-card"><header><div><strong>' . Escaper::html($patient['display_name_snapshot']) . '</strong><p>PID ' . (int)$patient['patient_pid'] . '</p></div><time>' . Escaper::html($patient['transferred_at']) . '</time></header>'
                    . '<section class="procedure-box"><h3>Procedure</h3><p>' . Escaper::html($patient['procedure_name']) . '</p></section>'
                    . '<section class="special-notes"><h3>Special Instructions</h3><p>' . ($notes === '' ? '<span class="muted">No special instructions entered by the doctor.</span>' : nl2br(Escaper::html($notes))) . '</p></section>'
                    . '<footer>Sending doctor: ' . Escaper::html($provider === '' ? 'Not available' : $provider) . $this->orTechLink($patient) . '</footer></article>';
            }
            $content .= '</div>';
        }
        return $this->layout($content . '</section>');
    }

    public function noLocation(array $locations): string
    {
        return $this->layout('<section class="empty-state"><h1>No ASC location assigned</h1><p>Ask the qsystem3 administrator to assign this account as an ASC Nurse.</p>' . ($locations === [] ? '' : $this->selector($locations, null)) . '</section>');
    }

    private function selector(array $locations, ?array $selected): string
    {
        if (count($locations) < 2) return '';
        $html = '<form method="post" action="/qsystem3/location/select" class="location-selector">' . Csrf::field() . '<input type="hidden" name="assignment_role" value="asc_nurse"><label>Clinic<select name="location_id">';
        foreach ($locations as $location) {
            $html .= '<option value="' . (int)$location['location_id'] . '"' . ((int)($selected['location_id'] ?? 0) === (int)$location['location_id'] ? ' selected' : '') . '>' . Escaper::html($location['display_name']) . '</option>';
        }
        return $html . '</select></label><button type="submit">Switch clinic</button></form>';
    }

    private function layout(string $content): string
    {
        $base = '/qsystem3' . ($this->locationCode === null ? '' : '/' . rawurlencode($this->locationCode)) . '/asc';
        return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>ASC patient list · qsystem3</title><link rel="stylesheet" href="/qsystem3/public/assets/secretary.css"><link rel="stylesheet" href="/qsystem3/public/assets/asc.css"></head><body><header class="app-header"><a class="brand" href="' . Escaper::attribute($base) . '"><span>Q3</span><strong>ASC</strong></a><div class="role-label">ASC Nurse</div></header><main class="page-shell">' . $content . '</main><script src="/qsystem3/public/assets/queue-refresh.js" data-endpoint="' . Escaper::attribute($base . '/revision') . '" defer></script></body></html>';
    }

    private function path(string $suffix): string
    {
        return '/qsystem3' . ($this->locationCode === null ? '' : '/' . rawurlencode($this->locationCode)) . '/asc' . $suffix;
    }

    private function orTechLink(array $patient): string
    {
        if ($this->locationCode !== 'dvmc') return '';
        return '<a class="button-link" target="_blank" rel="noopener" href="' . Escaper::attribute($this->path('/or-tech')) . '?queue_id=' . (int)$patient['queue_id'] . '">Print OR Tech</a>';
    }
}
