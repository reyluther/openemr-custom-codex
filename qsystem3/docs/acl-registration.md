# qsystem3 ACL Registration Plan

The LAB registration was completed during Phase 2C. Runtime authorization uses
OpenEMR's native `Gacl::acl_check('qsystem3', $permission, 'users', $username)` so
OpenEMR remains the authority for enabled rules, allow/deny results, object
mappings, and inheritance. `AclMain::aclCheckCore()` is intentionally unsuitable
here because its built-in Administrator override grants every object, including
qsystem3 roles that policy requires to remain isolated. qsystem3 does not add a
custom superuser bypass. Missing objects, inactive or missing users, unknown
permissions, and ACL failures all fail closed.

## Proposed permissions

The application policy uses the following ACO section/value pairs:

```text
section: qsystem3
values:
  access
  provider_queue
  secretary
  audit
```

These are managed through OpenEMR's GACL API by CLI-only deployment tools, never
by a web installer. `tools/register_acl.php --dry-run` performs complete preflight
without writing. `--apply` is reserved for an approved deployment and must not be
run against a database that has not been checkpointed.

## Assignment plan

- `qsystem3/access`: approved staff groups that need to enter qsystem3.
- `qsystem3/provider_queue`: doctor/provider groups only.
- `qsystem3/secretary`: the approved secretary group only.
- `qsystem3/audit`: designated supervisors/auditors only.

The initial approved doctor assignments are `ryan` and `jop`. The confirmed
secretary account is `jona` (Jonalyn Borromeo), an active non-provider account
with calendar access disabled. The tool ensures `jona` belongs to QSystem
Secretaries and never assigns `dvmcradio`. Future secretaries should normally
receive separate individual accounts created in the OpenEMR UI and then be added
administratively to QSystem Secretaries.

Provider-queue authorization is necessary but not sufficient: controller and
service methods must also compare the requested provider ID with the authenticated
user's provider ID. An ACL grant must never expose another provider's queue.

## Safe rollout

1. Back up all qsystem3-relevant ACL records and generate an exact ID manifest.
2. Confirm the current ACO/ARO section and value conventions in the LAB ACL administration UI.
3. Add each object idempotently: check section/value existence before adding it.
4. Assign permissions to approved existing groups.
5. Verify an authorized doctor, secretary, auditor, and an unauthorized user.
6. Confirm qsystem3 remains denied before registration and for missing/unknown permissions.

## Rollback

`tools/rollback_acl.php` reads the private checkpoint ID manifest. It defaults to
dry-run, requires both `--execute` and `--confirm=REMOVE-QSYSTEM3-ACL` to write,
and refuses rollback when managed groups or rules have unexpected relationships.
The manifest must remain outside the web tree and outside Git.

Neither registration nor rollback is part of ordinary application runtime.
