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
2. appends a new `[Plan note — YYYY-MM-DD HH:MM]` heading using the configured
   PHP/OpenEMR timezone;
3. copies the most recent note into the new entry; and
4. selects the copied text so it can immediately be edited or replaced.

On the first click, an unstructured existing Plan is treated as the previous
note. Later clicks copy only the content following the most recent generated
Plan-note heading. Nothing is saved until the normal OpenEMR form Save button
is used.

The earlier 83-field prototype and history drawer are preserved in Git tag
`ortho-encounter-1.5` and are not installed by this revision.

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

## Rollback

```bash
docker exec -i development-easy_mysql_1 \
  mariadb -uroot -proot openemr \
  < ortho_encounter_2/migrations/001_rollback.sql

ortho_encounter_2/scripts/remove_plugin.sh development-easy_openemr_1
```

Rollback refuses to run after any `LBFortho2` clinical encounter exists.
