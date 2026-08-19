# qsystem3 Manual Acceptance Tests

These tests are planning artifacts for the implementation phases after the foundation. Run only against the LAB instance with approved test data. Never use production or real patient data for test cases.

## Staff access and security

- Unauthenticated access to every staff route redirects or returns an authorization response; HTTP 200 alone is not accepted.
- An authenticated user without qsystem3 access is denied.
- A provider can access only the provider queue actions allowed by provider ACL and provider/location scope.
- A secretary can access secretary workflow only with the approved secretary ACL.
- An audit user can view history only with audit ACL.
- Every staff POST without a valid CSRF token is rejected.
- Every staff POST with an invalid action identifier is rejected.
- Exceptions do not expose SQL, credentials, cookies, tokens, or patient data.

## Doctor/provider actions

For a patient in `waiting`:

- Call changes `waiting` to `called`.
- Done changes `called` to `completed` and retains the queue row and event history.
- No Response changes `called` to `no_response`.
- Returning a no-response patient changes `no_response` to `waiting`.
- No Response increments the queue entry's call-attempt count and records the actor event.
- Send to Lab/X-ray changes `waiting` or `called` to `awaiting_lab_xray`.
- An awaiting laboratory/X-ray entry is not callable by the provider scheduler but remains active for duplicate prevention.
- Send to ASC changes `waiting` or `called` to `sent_to_asc` and creates one ASC item transactionally.
- Invalid transitions show a clear message and do not partially modify data.
- A stale version is rejected and does not overwrite a newer action.
- A provider cannot act on another provider/location queue without authorization.

## Laboratory/X-ray return

- A patient sent to laboratory/X-ray is removed from the active waiting selection.
- The original queue entry and event history remain available.
- The patient can re-identify using the patient-facing workflow.
- A valid return changes `awaiting_lab_xray` to `lab_xray_returned`.
- The return reuses the original logical queue entry, preserves its original enqueue time, and records a separate return time.
- The patient returns to the original provider/location.
- The returned patient receives elevated priority.
- A second active entry for the same patient/provider/location is rejected.
- A secretary override requires a reason and produces an audit event.

## Secretary workflow

- Pending registration list displays only pending records.
- Review/Edit validates the pending identifier and does not mutate data on GET.
- Approval validates fields, checks duplicates, inserts the approved queue entry, and removes or marks the pending record in one transaction.
- Approval automatically uses the selected provider and location.
- Duplicate active queue entry is rejected by default.
- Authorized override requires a non-empty reason and records the actor and reason.
- Delete is POST-only, CSRF-protected, ACL-protected, confirmed, and audited.
- Provider and location selectors contain only active authorized options.
- Queue filters cannot reveal unauthorized provider/location data.
- Completed/cancelled history is available through the audit/history view and is not deleted by page load.

## Patient-facing pages

- Registration offers English, Filipino, and Ilocano.
- The selected language remains active for the current workflow.
- The selected language is stored with the pending registration or queue record.
- Public pages do not inherit staff ACL requirements.
- Inputs are validated server-side.
- Output is escaped.
- Duplicate check-in is rejected for an active patient/provider/location queue unless an authorized secretary override is used.

## Kiosks and ASC

- Waiting-room kiosk shows only the configured public display data.
- Kiosk polling does not mutate queue state.
- ASC kiosk lists only active ASC items and refreshes safely.
- ASC completion records an event and retains history.
- Kiosks do not expose cookies, CSRF tokens, credentials, or unnecessary patient demographics.

## Scheduling

- Returned lab/X-ray patients have weight 3.
- Seniors age 60 or older on queue-entry date have weight 2.
- Regular patients have weight 1.
- Empty classes are skipped.
- FIFO is preserved within a class unless aging requires intervention.
- Maximum-wait aging prevents regular starvation.
- Sustained lab/X-ray returns do not permanently block seniors or regular patients.
- Scheduling is independent for each provider/location pair.
- Cursor state remains fair across separate requests.
