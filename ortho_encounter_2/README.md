# Ortho Encounter 2.0 — clone starting point

This revision creates `LBFortho2` as an independent copy of the current
`LBFmine` layout.

## Identity

- Source: `LBFmine` / **Ortho Encounter form**
- Target: `LBFortho2` / **Ortho Encounter 2.0**

The clone initially has the same sections, field IDs, ordering, data types,
conditions, layout metadata, and shared option-list references as `LBFmine`.
Only the LBF namespace and whole-form display title differ.

This is intentionally a simple baseline for field-by-field redesign. It does
not copy historical encounters and does not change `LBFmine` or ORtech.

## Plan notes

The `LBFortho2` companion plugin adds an **Add Note** button below the Plan
(`TxPlan`) textarea. Clicking it:

1. preserves all existing Plan content;
2. appends a new `[YYYY-MM-DD HH:MM]` heading using the configured
   PHP/OpenEMR timezone;
3. copies the most recent note into the new entry; and
4. selects the copied text so it can immediately be edited or replaced.

On the first click, an unstructured existing Plan is treated as the previous
note. Later clicks copy only the content following the most recent generated
Plan-note heading. Nothing is saved until the normal OpenEMR form Save button
is used.

## Legacy encounter preload

When a brand-new `LBFortho2` form is opened, the companion plugin finds the
patient's newest non-deleted `LBFmine` encounter and preloads matching,
patient-entered fields that are otherwise empty. This provides a transition
from the legacy form without copying database rows or changing historical
encounters.

The preload is a new-form default only. It never runs while reopening an
existing `LBFortho2` form, and it does not overwrite values already supplied by
the current encounter, an LBF default, or a newer 2.0 encounter. The values do
not become part of the new encounter until the user saves the form.

The earlier 83-field prototype and history drawer are preserved in Git tag
`ortho-encounter-1.5` and are not installed by this revision.

## History extensions

Migration `002_history_sections.sql` adds nested **Past Medical History** and
**Personal Social History** groups under History. Selected comorbidities,
custom conditions, Smoking, Vape, and Alcohol are additively synchronized to
native active `medical_problem` records when the form is saved. Medication rows
with optional doses are synchronized to native `medication` and
`lists_medication` records, so they appear in the Patient Dashboard.

Synchronization is duplicate-aware and never resolves or deletes a native
problem or medication when an LBF checkbox/row is removed. Native dashboard
records remain authoritative and can be edited through standard OpenEMR tools.

Custom conditions are stored one per line in the LBF. The **Add Custom
Condition** button starts a new bullet entry; these entries are patient-specific
and do not alter the system-wide comorbidity choice list.

Use the normal form **Save** action to run dashboard synchronization. LBF data
is still saved when a user lacks permission to add the corresponding native
issue type, but dashboard records are created only when allowed by OpenEMR ACLs.

## Prescriptions companion section

The form-specific plugin displays the patient's active native OpenEMR
prescriptions immediately after Notes. Users with native prescription add or
write permission also see an **Add Prescription** button, which opens
OpenEMR's standard prescription editor for the current patient.

Prescription data remains exclusively in OpenEMR's `prescriptions` table and
is not copied into `lbf_data`. The summary is populated when the encounter form
opens, so reopen or refresh the form after adding a prescription to update the
displayed list.

## Install

Create the target-namespace checkpoint first:

```bash
ortho_encounter_2/scripts/backup_configuration.sh \
  development-easy_mysql_1 openemr \
  ortho_encounter_2/backups/preclone_configuration.sql
```

Install the clone:

```bash
docker exec -i development-easy_mysql_1 \
  mariadb -uroot -proot openemr \
  < ortho_encounter_2/migrations/001_install.sql

docker exec -i development-easy_mysql_1 \
  mariadb -uroot -proot openemr \
  < ortho_encounter_2/migrations/002_history_sections.sql

ortho_encounter_2/scripts/deploy_plugin.sh development-easy_openemr_1
```

The migration aborts if `LBFmine` is missing or `LBFortho2` already has
configuration or clinical instances.

## Verify

```bash
docker exec -i development-easy_mysql_1 \
  mariadb -uroot -proot openemr \
  < ortho_encounter_2/tests/verify.sql
```

The comparison query must return no difference rows. On the current lab data,
both forms should have 8 group rows and 46 field rows.

Verify the History extension with:

```bash
docker exec -i development-easy_mysql_1 \
  mariadb -uroot -proot openemr \
  < ortho_encounter_2/tests/verify_history_sections.sql
```

After saving a disposable lab encounter, confirm selected comorbidities and
social-history items appear under Medical Problems, and medications/doses
appear under Medications on the Patient Dashboard. Saving the same form twice
must not create duplicates. Unchecking an item must not resolve an established
native dashboard record.

## Rollback

```bash
docker exec -i development-easy_mysql_1 \
  mariadb -uroot -proot openemr \
  < ortho_encounter_2/migrations/001_rollback.sql

ortho_encounter_2/scripts/remove_plugin.sh development-easy_openemr_1
```

Rollback refuses to run after any `LBFortho2` clinical encounter exists.
