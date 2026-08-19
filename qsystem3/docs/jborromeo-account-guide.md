# Jona Borromeo Account Guide

Create the account through the OpenEMR user interface only.

## Approved account settings

- Username: `jborromeo`
- First name: Jona
- Last name: Borromeo
- Active: Yes
- Provider: No
- Calendar: No
- Do not add Clinician, Physician, Administrator, or Auditor membership.
- Add QSystem Secretaries only after the account has been created successfully.
- Add the minimum ordinary OpenEMR login group only if OpenEMR requires it.

The administrator must choose and communicate the temporary password privately.
It must never appear in source code, terminal history, Git, screenshots, logs, or
implementation reports.

## Adding Jona or another future secretary

1. Create an individual, active, non-provider OpenEMR account in the UI.
2. Add that account to QSystem Secretaries through approved ACL administration.
3. Do not edit qsystem3 code for an individual user.
4. Verify native ACL results: `access` and `secretary` allowed;
   `provider_queue` and `audit` denied.
5. Record the administrative change in the approved operational change log.
