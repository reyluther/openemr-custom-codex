# qsystem3 Phase 1

qsystem3 is a new, isolated queue foundation for the LAB OpenEMR instance. It is intentionally separate from qsystem2 and initially runs at `/qsystem3/`.

## Phase 1 status

Phase 1 provides:

- OpenEMR runtime/session bootstrap for the `default` site
- OpenEMR ACL policy interfaces for staff, provider queue, secretary, and audit access
- OpenEMR-owned database connection access without embedded credentials
- CSRF, input validation, and output escaping helpers
- Normalized queue states and an explicit transition map
- Priority classification for lab/X-ray returns, seniors, and regular patients
- Deterministic weighted fair scheduling with maximum-wait aging
- Repository contracts for transactional state changes and duplicate prevention
- SQL migration and rollback files
- Unit tests that do not connect to the database

No migration is applied by Phase 1. There is no web-accessible migration installer.

## Runtime and security

The root entry point is `index.php`. It loads OpenEMR's `interface/globals.php` and relies on OpenEMR for sessions, authentication, active-site configuration, and the configured database connection. qsystem3 does not contain database usernames, passwords, host fallbacks, or patient records.

Staff controllers must use `OpenEmrAclAuthorization`. The expected ACL section is `qsystem3`, with permissions for `access`, `provider_queue`, `secretary`, and `audit`. ACL registration is an OpenEMR administration/deployment task and is not performed by Phase 1.

Authorization delegates to OpenEMR's native ACL evaluator and independently
requires an active authenticated user. Deployment tooling is CLI-only:
`tools/register_acl.php` requires `--dry-run` or explicit `--apply`, while
`tools/rollback_acl.php` is dry-run by default and requires a private checkpoint
manifest plus explicit destructive confirmation. These tools are not application
entry points and must remain blocked over HTTP.

## Phase 3A secretary routes

All secretary routes are authenticated, GET-only, and require both
`qsystem3/access` and `qsystem3/secretary`:

- `/qsystem3/secretary` — dashboard and operational totals.
- `/qsystem3/secretary/queues` — bounded provider/location queue overview.
- `/qsystem3/secretary/pending` — bounded pending-registration overview.
- `/qsystem3/secretary/patients` — constrained, read-only OpenEMR patient search.
- `/qsystem3/secretary/patient-summary?pid={positive integer}` — audited,
  restricted read-only summary.

Apache rewrites only the `/qsystem3/secretary` route family to the qsystem3 front
controller. Internal source, migration, test, configuration, and tool paths remain
blocked. Phase 3A exposes no state-changing route and does not provide public
registration, check-in, or provider actions.

Migration `002_qsystem3_patient_access_audit.sql` adds the append-only patient
search/summary access audit. Search events contain only aggregate counts; summary
events contain the PID and whether qsystem3 queue context existed. Neither event
stores the search text or displayed patient/clinical content.

## Multi-location administration

Migration 003 adds editable clinic settings, append-only user/location/role
assignments, administrative audit events, and location context on patient-access
audits. Administrators with `qsystem3/access` plus `qsystem3/audit` use
`/qsystem3/admin/locations`. Secretary views require an active secretary
assignment at the selected clinic. See `docs/location-assignments.md` for the
selection, reassignment, and future staff/location procedures.

Migration 006 binds every qsystem3 clinic to one canonical OpenEMR `facility.id`.
Facility-specific entry points use the stable location code, for example
`/qsystem3/dvmc/`, `/qsystem3/dvmc/doctor`, and
`/qsystem3/dvmc/secretary`. The same controllers serve every
facility. Provider and secretary assignments remain many-to-many, and every
staff request revalidates the requested facility assignment. New facilities are
created in OpenEMR first and can then be enabled in qsystem3 administration.

Migration 008 adds doctor-controlled queue positions. Up/Down changes are scoped
to the authenticated provider and selected facility, recorded in queue history,
and intentionally override automatic senior and Lab/X-ray priority while a
manual order remains. Secretaries may mark an awaiting Lab/X-ray patient as
returned only within their assigned facility; the normal queue state transition
then makes that patient callable by the assigned doctor.

## Phase 3C doctor routes

Provider pages are `/qsystem3/doctor`, `/qsystem3/doctor/queue`, and
`/qsystem3/doctor/history`. POST actions are `call-next`, `no-response`,
`requeue`, `send-lab`, `complete`, and `send-asc`; patient navigation uses the
GET-only `patient-record` route. Every route revalidates the active OpenEMR
provider, ACLs, selected location assignment, and—where applicable—queue-entry
ownership and optimistic version. Manual scheduler bypass is intentionally absent.

## Phase 4A patient intake

Anonymous routes under `/qsystem3/`, `/language`, `/checkin`, `/register`, and
`/confirmation` use a separate `qsystem3_patient_workflow` session namespace,
OpenEMR-compatible CSRF, no-store responses, bounded rate events, opaque pending
references, and English/Filipino/Ilocano language catalogs. Public identification
uses the deployed `pubpid` convention and normalized exact middle name.
Secretary approval uses OpenEMR `PatientService::insert()` and records a
retryable `recovery_required` state before queue completion.

After language selection, the kiosk separates existing-patient check-in from
new-patient registration. Existing patients never select a provider in the
browser: qsystem3 reads `patient_data.providerID` and verifies that the active
provider is assigned to the kiosk facility. Missing, inactive, or cross-facility
provider assignments fail with the same generic identification response.

Patient-facing pages must use a separate public route/controller policy. They must not call staff bootstrap authorization accidentally. Patient-facing language codes are `en`, `fil`, and `ilo`; the selected language must be stored in the patient session and the pending/queue record.

Every staff state-changing request must be a POST with an OpenEMR CSRF token, authenticated ACL authorization, validated stable action identifiers, prepared SQL, and an atomic transaction. Destructive GET actions are prohibited.

## Proposed directory structure

```text
qsystem3/
  bootstrap.php
  index.php
  public/index.php
  config/config.example.php
  migrations/001_qsystem3_initial.sql
  migrations/001_qsystem3_initial_down.sql
  src/
    Authorization/
    Contracts/
    Controller/
    Domain/
    Http/
    Infrastructure/
    Scheduling/
    Security/
    Support/
  tests/bootstrap.php
  tests/Unit/
  docs/manual-acceptance-tests.md
```

## Database and migration policy

The migration creates only `qsystem3_*` tables. It does not alter qsystem2 tables or OpenEMR-owned tables. Patient PIDs and provider IDs are references validated against OpenEMR at application boundaries; foreign keys target only qsystem3-owned tables for compatibility with OpenEMR upgrades.

Apply migrations only through an approved operational process after a backup and review. Never expose SQL files through a web installer. Before applying a migration:

1. Confirm the target is the LAB server and the active site is `default`.
2. Take a database backup according to the lab operations procedure.
3. Review the `up` and `down` SQL files.
4. Apply the `up` migration using a privileged deployment operator.
5. Verify only qsystem3 tables were created.
6. Record the migration and test results.

Rollback uses `001_qsystem3_initial_down.sql` and affects only qsystem3-owned tables. Rollback must be approved because it removes qsystem3 data and history.

## Data and concurrency rules

- Completed and cancelled queue rows are retained.
- Every state change creates a queue event with actor type, OpenEMR actor ID, timestamp, old state, new state, and optional reason.
- Active duplicate patient/provider/location entries are blocked by a unique generated identity key and must also be checked inside a transaction.
- Repository services must also query and warn about other active entries for the same patient, even when those entries belong to another provider or location.
- State changes must use optimistic version checks or row locks.
- Queue actions must reject stale versions and invalid transitions without partial writes.
- No page load performs queue cleanup or deletion.
- `awaiting_lab_xray` entries remain active for duplicate prevention but have `callable=0`, so normal provider scheduling cannot call them.
- A lab return reuses the same logical queue entry, sets `lab_returned_at`, restores `callable=1`, and records `lab_xray_returned` in the event history.
- A no-response transition increments `call_attempt_count` in the service transaction.
- Weighted round-robin cursor state is persisted per provider/location in `qsystem3_scheduler_state`; this keeps scheduling fair across requests and worker processes.

## Web exposure protection

The qsystem3 root `.htaccess` disables directory listings and blocks root SQL/Markdown/backup files. Local `.htaccess` files deny direct access to `config`, `docs`, `migrations`, `src`, and `tests`. Apache must permit these directory-local overrides for the protection to take effect; this Phase 1.5 change does not modify global Apache configuration. `index.php` and the explicitly routed `public/index.php` remain the only intended PHP entry points.

## Testing without a database

From the repository root, use the existing PHPUnit installation:

```bash
docker exec development-easy_openemr_1 php /var/www/localhost/htdocs/openemr/vendor/bin/phpunit \
  /var/www/localhost/htdocs/openemr/qsystem3/tests/Unit \
  --bootstrap /var/www/localhost/htdocs/openemr/qsystem3/tests/bootstrap.php
```

PHP syntax checks should use the container PHP version:

```bash
docker exec development-easy_openemr_1 php -l /var/www/localhost/htdocs/openemr/qsystem3/index.php
```

Phase 1 tests are pure unit tests and must not create tables, connect to the live database, submit forms, or authenticate automatically.
