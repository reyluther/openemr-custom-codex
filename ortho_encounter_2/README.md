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
```

Rollback refuses to run after any `LBFortho2` clinical encounter exists.
