# Jona Accounting Membership Audit

This is a read-only Phase 3A finding. Accounting is an existing native OpenEMR
group and is separate from QSystem Secretaries. Phase 3A does not change or remove
it.

Native OpenEMR ACL evaluation for `jona` shows:

| Capability | Effective result | Source/notes |
|---|---|---|
| Patient demographic edits | Allowed | Accounting grants `patients/demo` with `write`. |
| Appointment changes | Allowed by ACL | Accounting grants `patients/appt` with `write`; the account-level Calendar flag remains disabled. |
| Encounter authorization/coding/date changes | Allowed | Accounting grants `encounters/auth_a`, `coding_a`, and `date_a` with `write`. |
| Clinical-note edits | Denied | Neither `encounters/notes` nor `notes_a` write is granted. |
| Prescription changes | Denied | `patients/rx` write is not granted. |
| Document upload | Denied | `patients/docs` write is not granted. |
| Document deletion | Denied | `patients/docs_rm` is not granted. |
| Laboratory-result changes/signing | Denied | `patients/lab` and `patients/sign` write are not granted. |
| Billing/accounting changes | Allowed | Accounting grants `acct/bill`, `eob`, `rep`, and `rep_a` with `write`. |

These native OpenEMR capabilities do not expand qsystem3 permissions. Within
qsystem3, `jona` has only `access` and `secretary`; provider-queue, audit, and
unknown qsystem3 permissions remain denied. The Phase 3A secretary pages provide
no links or controls for any native OpenEMR mutation.
