# qsystem3 ACL Registration Plan

Phase 2A does not register ACLs or modify OpenEMR ACL tables. Until registration is completed, `OpenEmrAclAuthorization` denies access when the qsystem3 ACL objects are absent.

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

These must be created through the OpenEMR ACL administration/API conventions, not by a qsystem3 web installer. OpenEMR 7.0.3 provides ACL administration through the `gacl` UI and helper APIs such as `AclExtended::aclAdd`, `AclExtended::aclExist`, and `AclExtended::aclRemove`; the exact ACO/ARO mapping must be verified on the LAB instance before execution.

## Assignment plan

- `qsystem3/access`: approved staff groups that need to enter qsystem3.
- `qsystem3/provider_queue`: doctor/provider groups only.
- `qsystem3/secretary`: the approved secretary group only.
- `qsystem3/audit`: designated supervisors/auditors only.

Do not assume usernames. Identify doctor accounts from OpenEMR's provider/authorized-user administration and identify the Secretary account from the approved group assignment. Use group membership rather than hard-coded usernames wherever possible.

## Safe rollout

1. Back up the OpenEMR database and record the current ACL objects.
2. Confirm the current ACO/ARO section and value conventions in the LAB ACL administration UI.
3. Add each object idempotently: check section/value existence before adding it.
4. Assign permissions to approved existing groups.
5. Verify an authorized doctor, secretary, auditor, and an unauthorized user.
6. Confirm qsystem3 remains denied before registration and for missing/unknown permissions.

## Rollback

Use the OpenEMR ACL administration/API to remove only the qsystem3 objects and assignments created by this plan. Do not remove shared OpenEMR sections, groups, or unrelated ACL rules. Record object identifiers during registration so rollback is exact.

No ACL registration is executed by Phase 2A.
