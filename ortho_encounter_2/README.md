# Ortho Encounter 2.0

An isolated OpenEMR layout-based form (LBF) for outpatient orthopedic clinic
visits.

## Identity

- LBF/form directory: `LBFortho2`
- Display name: `Ortho Encounter 2.0`
- Legacy form preserved: `LBFmine`

## Design decisions

- Encounter date/time, provider, and facility remain native OpenEMR encounter
  metadata. They are not duplicated into `lbf_data`.
- All 83 fields are optional. No clinical finding is preselected.
- Four layout columns allow two compact fields per desktop row. The OpenEMR
  Bootstrap LBF renderer changes every field cell to `col-12` at narrow widths.
- Fourteen top-level groups use IDs `1` through `9` and `A` through `E`.
  Single-character IDs are required because the renderer treats each character
  in a group ID as a nesting level.
- Procedure, surgery-planning, and follow-up detail fields use native LBF skip
  conditions and appear only after their controlling Yes response.
- Diagnoses are narrative clinical impressions. Native OpenEMR Encounter
  Diagnosis remains authoritative for ICD-10 and billing to avoid parallel or
  conflicting billing data.
- Imaging uses narrative documentation in version 1. Repeatable structured
  study records are deferred because LBF repeatable groups do not provide the
  desired study-level model cleanly.
- Native OpenEMR problems and allergies remain authoritative. The form only
  records encounter-specific relevant history and reminders.
- No OR personnel or operative-record fields are included.

## Files

- `migrations/001_install.sql`: collision-guarded transactional installation
- `migrations/001_rollback.sql`: rollback that refuses to run after any
  `LBFortho2` clinical instance exists
- `scripts/backup_configuration.sh`: pre-install configuration checkpoint
- `scripts/deploy_plugin.sh`: guarded site-volume plugin deployment
- `scripts/remove_plugin.sh`: checksum-guarded plugin removal
- `tests/verify.sql`: read-only configuration and legacy verification
- `backups/preinstall_configuration.sql`: lab checkpoint generated before the
  first database write
- `sites/default/LBF/LBFortho2.plugin.php`: update-isolated responsive/history
  companion loaded only by `LBFortho2`

## Install in the lab

From the OpenEMR repository root:

```bash
ortho_encounter_2/scripts/backup_configuration.sh \
  development-easy_mysql_1 openemr \
  ortho_encounter_2/backups/preinstall_configuration.sql

docker exec -i development-easy_mysql_1 \
  mariadb -uroot -proot openemr \
  < ortho_encounter_2/migrations/001_install.sql

ortho_encounter_2/scripts/deploy_plugin.sh development-easy_openemr_1
```

The SQL migration aborts if `LBFortho2` or any `ortho2_*` list already exists.
It never updates or deletes an existing configuration row.

## Verify

```bash
docker exec -i development-easy_mysql_1 \
  mariadb -uroot -proot openemr \
  < ortho_encounter_2/tests/verify.sql

docker exec development-easy_openemr_1 php -l \
  /var/www/localhost/htdocs/openemr/sites/default/LBF/LBFortho2.plugin.php
```

Expected initial counts are 15 group rows (whole form plus 14 sections), 83
field rows, 119 option rows in 15 lists, and zero required fields.

## Rollback

Rollback is intentionally permitted only before the form has clinical data:

```bash
docker exec -i development-easy_mysql_1 \
  mariadb -uroot -proot openemr \
  < ortho_encounter_2/migrations/001_rollback.sql

ortho_encounter_2/scripts/remove_plugin.sh development-easy_openemr_1
```

If any row exists in `forms` with `formdir='LBFortho2'`, the SQL rollback aborts
instead of orphaning clinical data. A later rollback after clinical use must be
handled as a separately reviewed archival migration.

## Read-only orthopedic history

The companion plugin adds an **Orthopedic History** button. It loads at most 30
active encounters for the current patient, newest first, from both `LBFmine`
and `LBFortho2`. It displays date, provider, chief complaint/HPI, diagnosis,
clinical assessment, plan, and follow-up. Text is inserted with `textContent`,
and no edit links or write endpoints are exposed.

The panel is a right-side drawer on desktop and a full-width drawer on mobile.
This avoids invasive changes to the generic LBF renderer. A permanently split
desktop layout is deferred until real-world width and workflow testing confirms
that it does not reduce the usable form area excessively.

## Deferred work

- Repeatable structured imaging-study records
- Body-region-specific ROM and special-test templates
- Physician template selector and template versioning
- Patient-facing print/export formatting
- qsystem3, Orthanc, photo repository, and messaging integrations
- Rounds, ER consultation, operative-note, and full procedure-note forms

The `LBFortho2.plugin.php` hook and stable `ortho2_*` field namespace provide a
safe extension point for future selectable templates. No template currently
populates clinical findings automatically.

## Manual authenticated testing

Use a disposable lab patient/encounter and a normal authorized clinician login.

1. Open the encounter and choose **Ortho Encounter 2.0** under Clinical forms.
2. Confirm encounter date/time, provider selector, and facility context come
   from native OpenEMR rather than duplicate LBF fields.
3. At desktop width, confirm paired short fields share rows and narrative fields
   span the form. Open and close every section.
4. At a narrow/mobile viewport (about 360-412 px), confirm fields become a
   single column, controls remain touch-sized, and the page has no horizontal
   field scrolling.
5. Save a simple follow-up with visit type, body region, laterality, chief
   complaint, interval status/history, HPI, examination, diagnosis 1,
   assessment, plan, and follow-up instructions.
6. Reopen it and compare every saved value.
7. Add a second form in a different encounter for the same patient; save
   different text and confirm reopening either encounter does not overwrite the
   other.
8. Save a new consultation with interval status left blank or marked not
   applicable.
9. Set **Procedure Performed Today?** to Yes, confirm detail fields appear, save
   all procedure fields, and reopen. Confirm they remain hidden/deemphasized
   when No is selected.
10. Set **Surgery Recommended?** to Yes, complete all planning fields, save, and
    reopen. Confirm there are no surgeon, assistant, anesthesia, scrub, or
    circulating-nurse fields.
11. Set **Follow-up Required?** to Yes; save interval, optional date, Before Next
    Visit choices, and imaging/laboratory instructions.
12. Open **Orthopedic History**. Confirm newest-first read-only cards include
    both legacy and new orthopedic encounters and that Escape/Close dismisses
    the drawer. Repeat on mobile.
13. Add diagnosis codes through native Encounter Diagnosis/fee-sheet workflow
    and confirm the LBF narrative diagnoses do not create or remove billing
    diagnoses.
14. Open a current and a historical `LBFmine` encounter and confirm its layout
    and values are unchanged.
15. Open ORtech, confirm its current behavior is unchanged, and verify its
    pre-op/post-op fields behave exactly as before this installation.
16. Test with a clinician who has normal encounter-form ACLs; confirm CSRF save
    behavior and access denial behavior remain native OpenEMR behavior.
