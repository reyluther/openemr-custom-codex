<?php

/**
 * Form-specific behavior for Ortho Encounter 2.0.
 * Loaded only when the generic LBF renderer opens LBFortho2.
 */

function LBFortho2_javascript(): void
{
    $timeZone = date_default_timezone_get();
    ?>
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
    <?php
}

function LBFortho2_javascript_onload(): void
{
    echo "ortho2InstallPlanButton();\n";
}
