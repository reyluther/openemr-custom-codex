<?php

use OpenEMR\Common\Acl\AclMain;

/**
 * Form-specific behavior for Ortho Encounter 2.0.
 * Loaded only when the generic LBF renderer opens LBFortho2.
 */

function LBFortho2_javascript(): void
{
    global $pid, $formid;

    $timeZone = date_default_timezone_get();
    $legacyDefaults = [];
    if (!empty($pid) && empty($formid)) {
        $legacy = sqlQuery(
            "SELECT form_id FROM forms WHERE pid=? AND formdir='LBFmine' AND deleted=0 " .
            "ORDER BY date DESC, form_id DESC LIMIT 1",
            [(int) $pid]
        );
        if (!empty($legacy['form_id'])) {
            $result = sqlStatement(
                "SELECT d.field_id,d.field_value,t.data_type " .
                "FROM lbf_data d " .
                "JOIN layout_options t ON t.form_id='LBFortho2' AND t.field_id=d.field_id " .
                "WHERE d.form_id=? AND t.source='F' AND t.uor>0 AND d.field_value<>''",
                [(int) $legacy['form_id']]
            );
            while ($row = sqlFetchArray($result)) {
                $legacyDefaults[] = [
                    'fieldId' => (string) $row['field_id'],
                    'value' => (string) $row['field_value'],
                    'dataType' => (int) $row['data_type'],
                ];
            }
        }
    }
    $prescriptions = [];
    if (!empty($pid) && empty($GLOBALS['disable_prescriptions']) && AclMain::aclCheckCore('patients', 'rx')) {
        $result = sqlStatement(
            "SELECT drug, dosage, drug_dosage_instructions, quantity, refills, start_date, end_date " .
            "FROM prescriptions WHERE patient_id=? AND active=1 ORDER BY date_added DESC, id DESC",
            [(int) $pid]
        );
        while ($row = sqlFetchArray($result)) {
            $prescriptions[] = [
                'drug' => (string) ($row['drug'] ?? ''),
                'dose' => trim((string) (($row['drug_dosage_instructions'] ?? '') ?: ($row['dosage'] ?? ''))),
                'quantity' => (string) ($row['quantity'] ?? ''),
                'refills' => (string) ($row['refills'] ?? ''),
                'start' => (string) ($row['start_date'] ?? ''),
                'end' => (string) ($row['end_date'] ?? ''),
            ];
        }
    }
    $canAddPrescription = !empty($pid) && empty($GLOBALS['disable_prescriptions']) &&
        AclMain::aclCheckCore('patients', 'rx', '', ['write', 'addonly']);
    ?>
const ortho2LegacyDefaults = <?php echo json_encode(
    $legacyDefaults,
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
); ?>;
const ortho2CurrentPrescriptions = <?php echo json_encode(
    $prescriptions,
    JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
); ?>;

function ortho2PreloadLegacyEncounter() {
    ortho2LegacyDefaults.forEach((item) => {
        const fieldName = `form_${item.fieldId}`;
        const direct = document.getElementById(fieldName);

        if (item.dataType === 21) {
            if (direct && direct.type === 'checkbox') {
                if (!direct.checked) direct.checked = item.value !== '';
                direct.dispatchEvent(new Event('change', { bubbles: true }));
                return;
            }
            const selected = new Set(item.value.split('|'));
            document.querySelectorAll('input[type="checkbox"]').forEach((input) => {
                const prefix = fieldName + '[';
                if (!input.name.startsWith(prefix) || input.checked) return;
                const optionId = input.name.slice(prefix.length, -1);
                input.checked = selected.has(optionId);
                if (input.checked) input.dispatchEvent(new Event('change', { bubbles: true }));
            });
            return;
        }

        const radios = Array.from(document.querySelectorAll('input[type="radio"]'))
            .filter((input) => input.name === fieldName);
        if (radios.length) {
            if (!radios.some((input) => input.checked)) {
                const match = radios.find((input) => input.value === item.value);
                if (match) {
                    match.checked = true;
                    match.dispatchEvent(new Event('change', { bubbles: true }));
                }
            }
            return;
        }

        if (!direct || direct.disabled || direct.readOnly || direct.value !== '') return;
        direct.value = item.value;
        direct.dispatchEvent(new Event('input', { bubbles: true }));
        direct.dispatchEvent(new Event('change', { bubbles: true }));
    });
}

function ortho2InstallPrescriptions() {
    const notes = document.getElementById('div_lbf5');
    if (!notes || document.getElementById('ortho2-prescriptions-section')) return;

    const section = document.createElement('div');
    section.id = 'ortho2-prescriptions-section';

    const spacer = document.createElement('br');
    const heading = document.createElement('span');
    const label = document.createElement('label');
    label.className = 'mb-1 justify-content-start';
    label.setAttribute('role', 'button');
    const toggle = document.createElement('input');
    toggle.type = 'checkbox';
    toggle.className = 'mr-1';
    toggle.checked = true;
    const title = document.createElement('strong');
    title.textContent = <?php echo xlj('Prescriptions'); ?>;
    label.append(toggle, title);
    heading.appendChild(label);

    const body = document.createElement('div');
    body.id = 'div_ortho2_prescriptions';
    body.className = 'section clearfix';
    const content = document.createElement('div');
    content.className = 'container-fluid lbfdata py-2';
    body.appendChild(content);
    toggle.addEventListener('change', () => {
        body.style.display = toggle.checked ? 'block' : 'none';
    });

    if (ortho2CurrentPrescriptions.length) {
        const list = document.createElement('ul');
        list.className = 'list-group mb-3';
        ortho2CurrentPrescriptions.forEach((rx) => {
            const item = document.createElement('li');
            item.className = 'list-group-item';
            const drug = document.createElement('strong');
            drug.textContent = rx.drug || <?php echo xlj('Unnamed prescription'); ?>;
            item.appendChild(drug);
            const details = [];
            if (rx.dose) details.push(rx.dose);
            if (rx.quantity) details.push(<?php echo xlj('Quantity'); ?> + ': ' + rx.quantity);
            if (rx.refills) details.push(<?php echo xlj('Refills'); ?> + ': ' + rx.refills);
            if (rx.start) details.push(<?php echo xlj('Start'); ?> + ': ' + rx.start);
            if (rx.end) details.push(<?php echo xlj('End'); ?> + ': ' + rx.end);
            if (details.length) {
                const detail = document.createElement('div');
                detail.className = 'text-muted small mt-1';
                detail.textContent = details.join(' · ');
                item.appendChild(detail);
            }
            list.appendChild(item);
        });
        content.appendChild(list);
    } else {
        const empty = document.createElement('p');
        empty.className = 'text-muted mb-3';
        empty.textContent = <?php echo xlj('No active prescriptions recorded.'); ?>;
        content.appendChild(empty);
    }

<?php if ($canAddPrescription) { ?>
    const add = document.createElement('button');
    add.type = 'button';
    add.className = 'btn btn-primary mb-2';
    add.style.minHeight = '2.75rem';
    add.textContent = <?php echo xlj('Add Prescription'); ?>;
    add.addEventListener('click', () => {
        top.restoreSession();
        dlgopen(
            <?php echo js_escape($GLOBALS['webroot'] . '/controller.php?prescription&edit&id=0&pid=' . (int) $pid); ?>,
            'editScripts', 960, 500, '', <?php echo xlj('Add Prescription'); ?>
        );
    });
    content.appendChild(add);
<?php } ?>

    section.append(spacer, heading, body);
    notes.insertAdjacentElement('afterend', section);
}

function ortho2PlanTimestamp() {
    const formatter = new Intl.DateTimeFormat('en-CA', {
        timeZone: <?php echo js_escape($timeZone); ?>,
        year: 'numeric', month: '2-digit', day: '2-digit',
        hour: '2-digit', minute: '2-digit', hour12: false
    });
    const parts = Object.fromEntries(
        formatter.formatToParts(new Date())
            .filter((part) => part.type !== 'literal')
            .map((part) => [part.type, part.value])
    );
    return `${parts.year}-${parts.month}-${parts.day} ${parts.hour}:${parts.minute}`;
}

function ortho2LastPlanNote(value) {
    // Accept the current timestamp-only heading and the earlier prototype
    // heading so previously entered notes remain appendable.
    const marker = /^\[(?:Plan note — )?\d{4}-\d{2}-\d{2} \d{2}:\d{2}\]\s*$/gm;
    let match;
    let lastEnd = -1;
    while ((match = marker.exec(value)) !== null) {
        lastEnd = marker.lastIndex;
    }
    return (lastEnd >= 0 ? value.slice(lastEnd) : value).trim();
}

function ortho2AppendPlanNote() {
    const plan = document.getElementById('form_TxPlan');
    if (!plan || plan.disabled || plan.readOnly) {
        return;
    }

    const previousNote = ortho2LastPlanNote(plan.value);
    const prefix = plan.value.trim() === '' ? '' : plan.value.trimEnd() + '\n\n';
    const heading = `[${ortho2PlanTimestamp()}]\n`;
    const start = prefix.length + heading.length;
    plan.value = prefix + heading + previousNote;
    plan.dispatchEvent(new Event('input', { bubbles: true }));
    plan.dispatchEvent(new Event('change', { bubbles: true }));
    plan.focus();
    plan.setSelectionRange(start, plan.value.length);
}

function ortho2InstallPlanButton() {
    const plan = document.getElementById('form_TxPlan');
    if (!plan || document.getElementById('ortho2-add-plan-note')) {
        return;
    }

    const button = document.createElement('button');
    button.type = 'button';
    button.id = 'ortho2-add-plan-note';
    button.className = 'btn btn-secondary mt-2 mb-2';
    button.style.minHeight = '2.75rem';
    button.textContent = <?php echo xlj('Add Note'); ?>;
    button.addEventListener('click', ortho2AppendPlanNote);
    plan.insertAdjacentElement('afterend', button);
}

function ortho2InstallCustomConditionButton() {
    const field = document.getElementById('form_ortho2_pmh_custom');
    if (!field || document.getElementById('ortho2-add-custom-condition')) return;

    const button = document.createElement('button');
    button.type = 'button';
    button.id = 'ortho2-add-custom-condition';
    button.className = 'btn btn-secondary mt-2 mb-2';
    button.style.minHeight = '2.75rem';
    button.textContent = <?php echo xlj('Add Custom Condition'); ?>;
    button.addEventListener('click', () => {
        const prefix = field.value.trim() === '' ? '' : field.value.trimEnd() + '\n';
        field.value = prefix + '• ';
        field.dispatchEvent(new Event('input', { bubbles: true }));
        field.focus();
        field.setSelectionRange(field.value.length, field.value.length);
    });
    field.insertAdjacentElement('afterend', button);
}

function ortho2InstallMedicationEditor() {
    const storage = document.getElementById('form_ortho2_current_meds');
    if (!storage || document.getElementById('ortho2-medication-editor')) return;

    storage.classList.add('d-none');
    const editor = document.createElement('div');
    editor.id = 'ortho2-medication-editor';
    const rows = document.createElement('div');
    editor.appendChild(rows);

    const sync = () => {
        storage.value = Array.from(rows.querySelectorAll('.ortho2-med-row'))
            .map((row) => {
                const name = row.querySelector('.ortho2-med-name').value.trim();
                const dose = row.querySelector('.ortho2-med-dose').value.trim();
                return name ? `${name}\t${dose}` : '';
            })
            .filter(Boolean)
            .join('\n');
        storage.dispatchEvent(new Event('input', { bubbles: true }));
    };

    const addRow = (name = '', dose = '') => {
        const row = document.createElement('div');
        row.className = 'ortho2-med-row form-row align-items-center mb-2';
        const nameWrap = document.createElement('div');
        nameWrap.className = 'col-12 col-md-6';
        const nameInput = document.createElement('input');
        nameInput.type = 'text';
        nameInput.className = 'ortho2-med-name form-control';
        nameInput.placeholder = <?php echo xlj('Medication'); ?>;
        nameInput.value = name;
        const doseWrap = document.createElement('div');
        doseWrap.className = 'col-10 col-md-5 mt-2 mt-md-0';
        const doseInput = document.createElement('input');
        doseInput.type = 'text';
        doseInput.className = 'ortho2-med-dose form-control';
        doseInput.placeholder = <?php echo xlj('Dose (optional)'); ?>;
        doseInput.value = dose;
        const removeWrap = document.createElement('div');
        removeWrap.className = 'col-2 col-md-1 mt-2 mt-md-0';
        const remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'btn btn-outline-danger btn-block';
        remove.setAttribute('aria-label', <?php echo xlj('Remove medication row'); ?>);
        remove.textContent = '×';
        nameInput.addEventListener('input', sync);
        doseInput.addEventListener('input', sync);
        remove.addEventListener('click', () => { row.remove(); sync(); });
        nameWrap.appendChild(nameInput);
        doseWrap.appendChild(doseInput);
        removeWrap.appendChild(remove);
        row.append(nameWrap, doseWrap, removeWrap);
        rows.appendChild(row);
        return nameInput;
    };

    storage.value.split(/\r?\n/).filter(Boolean).forEach((line) => {
        const parts = line.split(/\t|\s+\|\s+/, 2);
        addRow(parts[0] || '', parts[1] || '');
    });
    if (!rows.children.length) addRow();

    const add = document.createElement('button');
    add.type = 'button';
    add.className = 'btn btn-secondary mt-1 mb-2';
    add.style.minHeight = '2.75rem';
    add.textContent = <?php echo xlj('Add Medication'); ?>;
    add.addEventListener('click', () => addRow().focus());
    editor.appendChild(add);
    storage.insertAdjacentElement('afterend', editor);
}
    <?php
}

function LBFortho2_javascript_onload(): void
{
    echo "ortho2PreloadLegacyEncounter();\n";
    echo "ortho2InstallPrescriptions();\n";
    echo "ortho2InstallPlanButton();\n";
    echo "ortho2InstallCustomConditionButton();\n";
    echo "ortho2InstallMedicationEditor();\n";
}

function LBFortho2_clean_lines(string $value): array
{
    $items = [];
    foreach (preg_split('/\R/u', $value) ?: [] as $line) {
        $line = preg_replace('/^[\s\x{2022}\-*]+/u', '', trim($line));
        $line = trim((string) $line);
        if ($line !== '') {
            $items[] = function_exists('mb_substr') ? mb_substr($line, 0, 255) : substr($line, 0, 255);
        }
    }
    return array_values(array_unique($items));
}

function LBFortho2_add_native_issue(int $pid, string $type, string $title, string $comments = ''): ?int
{
    $title = trim(function_exists('mb_substr') ? mb_substr($title, 0, 255) : substr($title, 0, 255));
    if ($title === '') return null;

    $existing = sqlQuery(
        "SELECT id, activity FROM lists WHERE pid=? AND type=? AND TRIM(title)=? ORDER BY activity DESC,id DESC LIMIT 1",
        [$pid, $type, $title]
    );
    if (!empty($existing['id'])) {
        if (empty($existing['activity'])) {
            sqlStatement(
                "UPDATE lists SET activity=1,enddate=NULL,user=?,groupname=? WHERE id=? AND pid=? AND type=?",
                [$_SESSION['authUser'], $_SESSION['authProvider'], $existing['id'], $pid, $type]
            );
        }
        return (int) $existing['id'];
    }

    require_once $GLOBALS['srcdir'] . '/lists.inc.php';
    $id = addList($pid, $type, $title, $comments, 1);
    sqlStatement("UPDATE lists SET begdate=CURDATE() WHERE id=? AND pid=?", [$id, $pid]);
    setListTouch($pid, $type);
    return (int) $id;
}

function LBFortho2_sync_dashboard(): void
{
    global $pid, $formid;
    if (!$pid || !$formid) return;

    $value = static function (string $fieldId) use ($formid): string {
        $row = sqlQuery(
            "SELECT field_value FROM lbf_data WHERE form_id=? AND field_id=? LIMIT 1",
            [(int) $formid, $fieldId]
        );
        return (string) ($row['field_value'] ?? '');
    };

    if (AclMain::aclCheckIssue('medical_problem', '', ['write', 'addonly'])) {
        $selected = array_filter(explode('|', $value('ortho2_pmh_conditions')));
        foreach ($selected as $optionId) {
            $option = sqlQuery(
                "SELECT title FROM list_options WHERE list_id='ortho2_ortho_comorb' AND option_id=? AND activity=1",
                [$optionId]
            );
            if (!empty($option['title'])) {
                LBFortho2_add_native_issue((int) $pid, 'medical_problem', $option['title'], 'Added from Ortho Encounter 2.0');
            }
        }
        foreach (LBFortho2_clean_lines($value('ortho2_pmh_custom')) as $condition) {
            LBFortho2_add_native_issue((int) $pid, 'medical_problem', $condition, 'Added from Ortho Encounter 2.0');
        }
        foreach ([
            'ortho2_social_smoking' => 'Tobacco smoking',
            'ortho2_social_vape' => 'Vaping / electronic cigarette use',
            'ortho2_social_alcohol' => 'Alcohol use',
        ] as $fieldId => $title) {
            if ($value($fieldId) !== '') {
                LBFortho2_add_native_issue((int) $pid, 'medical_problem', $title, 'Added from Ortho Encounter 2.0 social history');
            }
        }
    }

    if (AclMain::aclCheckIssue('medication', '', ['write', 'addonly'])) {
        foreach (LBFortho2_clean_lines($value('ortho2_current_meds')) as $line) {
            $parts = preg_split('/\t|\s+\|\s+/', $line, 2);
            $name = trim((string) ($parts[0] ?? ''));
            $dose = trim((string) ($parts[1] ?? ''));
            if ($name === '') continue;
            $listId = LBFortho2_add_native_issue((int) $pid, 'medication', $name, $dose);
            if (!$listId) continue;
            $med = sqlQuery("SELECT id FROM lists_medication WHERE list_id=? ORDER BY id DESC LIMIT 1", [$listId]);
            if (!empty($med['id'])) {
                if ($dose !== '') {
                    sqlStatement("UPDATE lists_medication SET drug_dosage_instructions=? WHERE id=? AND list_id=?", [$dose, $med['id'], $listId]);
                }
            } else {
                sqlStatement(
                    "INSERT INTO lists_medication (list_id,drug_dosage_instructions,usage_category,usage_category_title,request_intent,request_intent_title) VALUES (?,?,?,?,?,?)",
                    [$listId, $dose, 'community', 'Home/Community', 'order', 'Order']
                );
            }
        }
    }
}

function LBFortho2_save_exit(): bool
{
    LBFortho2_sync_dashboard();
    return false;
}
