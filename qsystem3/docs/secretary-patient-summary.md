# Secretary Read-only Patient Summary

The approved secretary interface is a qsystem3-owned, read-only patient-summary
page. It must not grant broad Clinician, Physician, Administrator, or Auditor
access merely to reuse OpenEMR chart screens.

## Initial minimum-necessary display

- PID, full name, date of birth, calculated age, and sex.
- Contact fields needed for registration or check-in only.
- Address needed for registration verification.
- Assigned provider.
- Queue location and current queue status.
- Encounter dates and provider names, without editable encounter content.
- Finalized laboratory-result summaries.
- Finalized radiology-report summaries.
- Active medication summary, without prescribing controls.
- A document list only when sensitivity and document-access policy can be
  enforced for each item.

Detailed billing information is excluded from the initial interface.

## Phase 3A implementation decision

Phase 3A includes identity/demographics, limited contact and address verification,
assigned provider, current qsystem3 queue context, lab/X-ray workflow state from
qsystem3, and recent qsystem3 queue history.

The following clinical categories are deliberately omitted for now:

- Encounter dates and provider names: encounters can carry sensitivity values,
  but there is no single verified secretary-safe projection across encounter and
  form-level sensitivity rules.
- Laboratory summaries: the installed workflows do not expose one consistently
  verified finalized-result rule suitable for this restricted role.
- Radiology reports: finalized state and document sensitivity vary by source and
  module.
- Active medications: an `active` prescription flag does not establish chart
  sensitivity clearance for this role.
- Documents/downloads: safe listing requires per-document category and sensitivity
  checks plus a restricted download controller, which is outside Phase 3A.

No category should be enabled merely because its underlying table can be queried.

## Mandatory protections

- Enforce both `qsystem3/access` and `qsystem3/secretary` on the server.
- Provide no edit, save, upload, delete, sign, prescribe, or billing controls.
- Do not link directly to OpenEMR edit pages.
- Exclude draft, preliminary, and otherwise unfinalized clinical content.
- Use parameterized queries with an explicit allow-list of selected columns.
- Audit every patient-record view with actor, patient, purpose/context, and time;
  never place clinical content in the audit message.
- Apply minimum-necessary display, encounter sensitivity, and per-document access
  checks before rendering.
- Escape every displayed value and fail closed when authorization or sensitivity
  status cannot be determined.
- Keep all mutations on separate routes that are unavailable to secretaries.

Patient searches are recorded as aggregate audit events without query text.
Patient-summary views must successfully append an audit event before any summary
HTML is returned. Audit failure therefore fails the response closed.

## Future extension points

Radiology, laboratory, and pharmacy modules may later provide approved finalized
summaries through narrow service interfaces. Each module must enforce its own
finalization, sensitivity, and record-scope rules in addition to qsystem3 ACLs.
No future-module permission, ACL object, route, or implementation is registered by
this design document.
