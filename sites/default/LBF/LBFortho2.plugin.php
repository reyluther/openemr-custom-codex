<?php

/**
 * Companion UX for the LBFortho2 layout-based form.
 *
 * Keeps history read-only and scoped to the active patient. The generic LBF
 * renderer loads this file only for formdir LBFortho2.
 */

function LBFortho2_history_rows(): array
{
    global $pid, $formid;

    $forms = [];
    $result = sqlStatement(
        "SELECT f.form_id, f.formdir, f.form_name, f.encounter, f.user, " .
        "COALESCE(fe.date, f.date) AS encounter_date, " .
        "TRIM(CONCAT(COALESCE(u.fname, ''), ' ', COALESCE(u.lname, ''))) AS provider_name " .
        "FROM forms f " .
        "LEFT JOIN form_encounter fe ON fe.pid = f.pid AND fe.encounter = f.encounter " .
        "LEFT JOIN users u ON u.id = f.provider_id " .
        "WHERE f.pid = ? AND f.deleted = 0 " .
        "AND f.formdir IN ('LBFmine', 'LBFortho2') " .
        "AND f.form_id <> ? " .
        "ORDER BY COALESCE(fe.date, f.date) DESC, f.form_id DESC LIMIT 30",
        [(int) $pid, (int) $formid]
    );

    while ($form = sqlFetchArray($result)) {
        $forms[] = $form;
    }

    if (!$forms) {
        return [];
    }

    $wantedFields = [
        'ortho2_chief_complaint', 'ortho2_dx1', 'ortho2_assessment',
        'ortho2_plan', 'ortho2_next_visit_instructions',
        'reason', 'HPI', 'orthoDx1', 'TxPlan',
    ];
    $formIds = array_map(static fn(array $form): int => (int) $form['form_id'], $forms);
    $formPlaceholders = implode(',', array_fill(0, count($formIds), '?'));
    $fieldPlaceholders = implode(',', array_fill(0, count($wantedFields), '?'));
    $dataResult = sqlStatement(
        "SELECT form_id, field_id, field_value FROM lbf_data " .
        "WHERE form_id IN ($formPlaceholders) AND field_id IN ($fieldPlaceholders)",
        array_merge($formIds, $wantedFields)
    );
    $data = [];
    while ($item = sqlFetchArray($dataResult)) {
        $data[(int) $item['form_id']][(string) $item['field_id']] = (string) $item['field_value'];
    }

    $rows = [];
    foreach ($forms as $form) {
        $fieldMap = $form['formdir'] === 'LBFortho2'
            ? [
                'chief_complaint' => 'ortho2_chief_complaint',
                'diagnosis' => 'ortho2_dx1',
                'assessment' => 'ortho2_assessment',
                'plan' => 'ortho2_plan',
                'followup' => 'ortho2_next_visit_instructions',
            ]
            : [
                'chief_complaint' => 'reason',
                'diagnosis' => 'orthoDx1',
                'assessment' => '',
                'plan' => 'TxPlan',
                'followup' => '',
            ];

        $values = array_fill_keys(array_keys($fieldMap), '');
        foreach ($fieldMap as $key => $fieldId) {
            if ($fieldId === '') {
                continue;
            }
            $values[$key] = $data[(int) $form['form_id']][$fieldId] ?? '';
        }

        // LBFmine's reason field was rarely populated; HPI is a useful read-only
        // fallback for the history card without changing the legacy form.
        if ($form['formdir'] === 'LBFmine' && $values['chief_complaint'] === '') {
            $values['chief_complaint'] = $data[(int) $form['form_id']]['HPI'] ?? '';
        }

        $provider = trim((string) $form['provider_name']);
        if ($provider === '') {
            $provider = (string) $form['user'];
        }

        $rows[] = [
            'date' => oeFormatShortDate(substr((string) $form['encounter_date'], 0, 10)),
            'provider' => $provider,
            'form' => (string) $form['form_name'],
            'encounter' => (string) $form['encounter'],
            'chiefComplaint' => $values['chief_complaint'],
            'diagnosis' => $values['diagnosis'],
            'assessment' => $values['assessment'],
            'plan' => $values['plan'],
            'followup' => $values['followup'],
        ];
    }

    return $rows;
}

function LBFortho2_additional_buttons(): void
{
    echo '<button type="button" class="btn btn-secondary" id="ortho2-history-toggle">' .
        xlt('Orthopedic History') . '</button>';
}

function LBFortho2_javascript(): void
{
    $historyJson = json_encode(
        LBFortho2_history_rows(),
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
    );
    if ($historyJson === false) {
        $historyJson = '[]';
    }

    echo "\nconst ortho2HistoryRows = " . $historyJson . ";\n";
    ?>
function ortho2BuildHistoryPanel() {
    if (document.getElementById('ortho2-history-panel')) {
        return;
    }

    const style = document.createElement('style');
    style.textContent = `
        .ortho2-history-panel {
            position: fixed; top: 0; right: 0; z-index: 1055;
            width: min(42rem, 46vw); height: 100vh; overflow-y: auto;
            background: var(--white, #fff); color: var(--dark, #212529);
            border-left: 1px solid #ced4da; box-shadow: -0.25rem 0 1rem rgba(0,0,0,.18);
            padding: 1rem; transform: translateX(102%); transition: transform .2s ease;
        }
        .ortho2-history-panel.is-open { transform: translateX(0); }
        .ortho2-history-card { border: 1px solid #dee2e6; border-radius: .35rem; padding: .75rem; margin-bottom: .75rem; }
        .ortho2-history-card dt { margin-top: .45rem; }
        .ortho2-history-card dd { white-space: pre-wrap; margin-bottom: .25rem; }
        .ortho2-history-close { min-width: 2.75rem; min-height: 2.75rem; }
        #ortho2-history-toggle { min-height: 2.75rem; margin-left: .4rem; }
        @media (max-width: 767.98px) {
            .ortho2-history-panel { width: 100vw; }
            .lbfdata textarea, .lbfdata input[type="text"], .lbfdata select { min-height: 2.75rem; font-size: 1rem; }
            .lbfdata textarea { width: 100%; }
            .lbfdata input[type="radio"], .lbfdata input[type="checkbox"] { width: 1.25rem; height: 1.25rem; }
        }
    `;
    document.head.appendChild(style);

    const panel = document.createElement('aside');
    panel.id = 'ortho2-history-panel';
    panel.className = 'ortho2-history-panel';
    panel.setAttribute('aria-hidden', 'true');

    const heading = document.createElement('div');
    heading.className = 'd-flex justify-content-between align-items-center mb-3';
    const title = document.createElement('h4');
    title.className = 'mb-0';
    title.textContent = <?php echo xlj('Previous Orthopedic Encounters'); ?>;
    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'btn btn-secondary ortho2-history-close';
    close.textContent = '×';
    close.setAttribute('aria-label', <?php echo xlj('Close history'); ?>);
    heading.append(title, close);
    panel.appendChild(heading);

    if (!ortho2HistoryRows.length) {
        const empty = document.createElement('p');
        empty.textContent = <?php echo xlj('No previous orthopedic encounters found.'); ?>;
        panel.appendChild(empty);
    }

    const labels = {
        chiefComplaint: <?php echo xlj('Chief Complaint / HPI'); ?>,
        diagnosis: <?php echo xlj('Diagnosis'); ?>,
        assessment: <?php echo xlj('Clinical Assessment'); ?>,
        plan: <?php echo xlj('Plan'); ?>,
        followup: <?php echo xlj('Follow-up'); ?>
    };

    ortho2HistoryRows.forEach((row) => {
        const card = document.createElement('article');
        card.className = 'ortho2-history-card';
        const meta = document.createElement('strong');
        meta.textContent = [row.date, row.provider, row.form].filter(Boolean).join(' · ');
        card.appendChild(meta);
        const details = document.createElement('dl');
        Object.keys(labels).forEach((key) => {
            if (!row[key]) return;
            const dt = document.createElement('dt');
            dt.textContent = labels[key];
            const dd = document.createElement('dd');
            dd.textContent = row[key];
            details.append(dt, dd);
        });
        card.appendChild(details);
        panel.appendChild(card);
    });

    const setOpen = (open) => {
        panel.classList.toggle('is-open', open);
        panel.setAttribute('aria-hidden', open ? 'false' : 'true');
    };
    close.addEventListener('click', () => setOpen(false));
    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape') setOpen(false);
    });
    document.body.appendChild(panel);

    const toggle = document.getElementById('ortho2-history-toggle');
    if (toggle) toggle.addEventListener('click', () => setOpen(!panel.classList.contains('is-open')));
}
    <?php
}

function LBFortho2_javascript_onload(): void
{
    echo "ortho2BuildHistoryPanel();\n";
}
