# Phase 3A Manual Browser Tests

Use a private browser session. Do not save credentials in scripts or browser
automation, and do not submit or modify any OpenEMR record.

## Jona

1. Sign in normally as `jona`.
2. Open `/qsystem3/secretary`; confirm the professional blue dashboard and the
   non-error “Queue setup is not complete” state.
3. Open Queues and Pending; confirm empty states and that all forms use GET.
4. Open Patient search. Confirm a one-character name and `%` are rejected.
5. Search using an approved test PID or constrained name. Confirm results show
   only PID, name, DOB/age, sex, city/state, and masked contact digits.
6. Open a summary and confirm identity, limited contact/address, assigned provider,
   and qsystem3 queue context only. Confirm there are no edit, save, upload,
   delete, sign, prescribe, billing, or document-download controls.
7. Confirm the page states that unsafe clinical categories are unavailable.

## Ryan

1. Sign in normally as `ryan`.
2. Open `/qsystem3/`; confirm “No active clinic location configured.”
3. Open `/qsystem3/secretary`; confirm HTTP 403 secretary denial.

## Additional denial checks

- Confirm `jop` and `dvmcradio` receive HTTP 403 on every secretary route.
- Confirm an unauthenticated private session is redirected to OpenEMR login.
- Confirm POST requests to secretary routes receive HTTP 405.
- Confirm `/qsystem3/src/`, `/qsystem3/migrations/`, `/qsystem3/tests/`, and
  `/qsystem3/tools/` resources remain HTTP 404.
