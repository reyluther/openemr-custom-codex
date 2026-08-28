<?php

declare(strict_types=1);

namespace QSystem3\View;

use QSystem3\Security\Csrf;
use QSystem3\Security\Escaper;

final class AdminView
{
    public function index(array $locations, array $assignments, array $providers, array $secretaries, array $ascNurses, array $facilities): string
    {
        $token = Csrf::field();
        $locationOptions = $this->options($locations, 'id', 'display_name');
        $content = '<section class="page-heading"><div><p class="eyebrow">Administrator</p><h1>Clinic locations and staff</h1><p>Assignments are effective on the next request and history is retained.</p></div></section>';
        $content .= '<section class="panel"><h2>Add clinic location</h2><form method="post" action="/qsystem3/admin/locations/create" class="filter-grid">' . $token .
            '<label>OpenEMR facility<select name="openemr_facility_id" required>'.$this->options($facilities,'id','name').'</select></label><label>Stable URL code<input name="code" required maxlength="64" pattern="[a-z0-9]+(?:-[a-z0-9]+)*"></label>' .
            '<label>Description<input name="description" maxlength="500"></label><label>Display order<input type="number" name="display_order" min="0" max="100000" value="100"></label><button type="submit">Add location</button></form></section>';
        $content .= '<section class="panel"><h2>Locations</h2><div class="table-wrap"><table><thead><tr><th>Code</th><th>Editable settings</th></tr></thead><tbody>';
        foreach ($locations as $row) {
            $content .= '<tr><td><strong>' . Escaper::html($row['location_code']) . '</strong><br>OpenEMR facility #' . (int)$row['openemr_facility_id'] . '<br>' . ((int)$row['active'] === 1 ? 'Active' : 'Inactive') . '</td><td><form method="post" action="/qsystem3/admin/locations/update" class="filter-grid">' . $token .
                '<input type="hidden" name="id" value="' . (int)$row['id'] . '"><input type="hidden" name="version" value="' . (int)$row['version'] . '">' .
                '<label>Name<input name="name" required maxlength="150" value="' . Escaper::attribute($row['display_name']) . '"></label><label>Description<input name="description" maxlength="500" value="' . Escaper::attribute($row['description'] ?? '') . '"></label>' .
                '<label>Order<input type="number" name="display_order" min="0" max="100000" value="' . (int)$row['display_order'] . '"></label><label><input type="checkbox" name="active" value="1"' . ((int)$row['active'] === 1 ? ' checked' : '') . '> Active</label><button type="submit">Save</button></form></td></tr>';
        }
        $content .= '</tbody></table></div></section>';
        $content .= '<section class="panel"><h2>Assign staff</h2>' . $this->assignmentForm('Provider', 'provider', $providers, $locationOptions, $token) . $this->assignmentForm('Secretary', 'secretary', $secretaries, $locationOptions, $token) . $this->assignmentForm('ASC Nurse', 'asc_nurse', $ascNurses, $locationOptions, $token) . '</section>';
        $content .= '<section class="panel"><h2>Assignment history</h2><div class="table-wrap"><table><thead><tr><th>User</th><th>Role</th><th>Location</th><th>Status</th><th>Created</th><th>Deactivated</th><th></th></tr></thead><tbody>';
        foreach ($assignments as $row) {
            $content .= '<tr><td>' . Escaper::html($row['username']) . '</td><td>' . Escaper::html($row['assignment_role']) . '</td><td>' . Escaper::html($row['display_name']) . '</td><td>' . ((int)$row['active'] === 1 ? 'Active' : 'Inactive') . '</td><td>' . Escaper::html($row['created_at']) . '</td><td>' . Escaper::html($row['deactivated_at'] ?? '') . '</td><td>';
            if ((int)$row['active'] === 1) { $content .= '<form method="post" action="/qsystem3/admin/assignments/deactivate">' . $token . '<input type="hidden" name="id" value="' . (int)$row['id'] . '"><input type="hidden" name="version" value="' . (int)$row['version'] . '"><input type="hidden" name="location_id" value="' . (int)$row['location_id'] . '"><button type="submit">Unassign</button></form>'; }
            $content .= '</td></tr>';
        }
        return $this->layout($content . '</tbody></table></div></section>');
    }

    private function assignmentForm(string $label, string $role, array $users, string $locations, string $token): string
    {
        return '<form method="post" action="/qsystem3/admin/assignments/create" class="filter-grid">' . $token . '<input type="hidden" name="assignment_role" value="' . $role . '"><label>' . $label . '<select name="username" required>' . $this->options($users, 'username', 'username') . '</select></label><label>Clinic<select name="location_id" required>' . $locations . '</select></label><button type="submit">Assign ' . strtolower($label) . '</button></form>';
    }

    private function options(array $rows, string $value, string $label): string
    {
        $html = '<option value="">Select</option>'; foreach ($rows as $row) { $html .= '<option value="' . Escaper::attribute($row[$value]) . '">' . Escaper::html($row[$label]) . '</option>'; } return $html;
    }

    private function layout(string $content): string
    {
        return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Location administration · qsystem3</title><link rel="stylesheet" href="/qsystem3/public/assets/secretary.css"></head><body><header class="app-header"><a class="brand" href="/qsystem3/"><span>Q3</span><strong>Queue System</strong></a><nav><a class="active" href="/qsystem3/admin/locations">Locations &amp; staff</a></nav><div class="role-label">Administrator</div></header><main class="page-shell">' . $content . '</main></body></html>';
    }
}
