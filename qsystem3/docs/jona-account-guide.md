# Jonalyn Borromeo Account Guide

The intended secretary already has an individual OpenEMR account. Do not create
the previously proposed `jborromeo` account.

## Confirmed account

- Username: `jona`
- Display name: Jonalyn Borromeo
- Role: QSystem Secretary
- Active: Yes
- Provider: No
- Calendar: No
- Existing ordinary group: Accounting
- qsystem3 group: QSystem Secretaries
- No Clinician, Physician, Administrator, Doctor, Auditor, QSystem Doctors, or
  QSystem Auditors membership

Do not change the password, name, ordinary memberships, provider status, or
calendar status as part of qsystem3 administration. Passwords must never appear
in source code, terminal history, Git, screenshots, logs, or implementation
reports.

## Adding a future secretary

1. Create a separate individual, active, non-provider OpenEMR account in the UI.
2. Disable provider and calendar capability unless separately approved.
3. Add the account to QSystem Secretaries through approved ACL administration.
4. Do not edit qsystem3 authorization code for an individual user.
5. Verify native ACL results: `access` and `secretary` allowed;
   `provider_queue`, `audit`, and unknown permissions denied.
6. Record the administrative change in the approved operational change log.
