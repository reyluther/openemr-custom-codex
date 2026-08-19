# Phase 4A manual acceptance

Use no real patient during automated testing. For a controlled manual test, obtain explicit approval and use an authorized test record under clinic policy.

1. Open `/qsystem3/` without a staff login and test English, Filipino, and Ilocano; verify Change Language, validation, review, confirmation, and Start Over retain or clear state correctly.
2. Confirm the post-language page offers Existing patient and New patient. Existing patient must not show a provider selector; its OpenEMR `patient_data.providerID` must be active and assigned at the kiosk facility. New registration retains the facility-scoped provider choice pending a separate default-assignment policy.
3. Identify an approved test patient using public ID and required exact middle name. Verify incorrect combinations always produce the same generic response; the existing-patient form must not request DOB or offer a no-middle-name checkbox.
4. Confirm normal check-in creates one waiting row/event, age 60 is senior, age 59 is regular, and duplicate submission does not create another active row.
5. For an approved disposable workflow entry in `awaiting_lab_xray`, confirm the same queue ID returns with elevated priority; a repeated submission fails safely. Do not create this fixture in LAB automatically.
6. Submit a new registration, review/edit it without demographics in URLs, and confirm only the opaque reference is displayed.
7. As Jona, verify DVMC pending review/edit/associate/return/reject actions and confirm San Mateo records are inaccessible.
8. With explicit authorization, approve one controlled registration through OpenEMR PatientService and verify queue creation. Simulate queue failure only with a mocked creator/database and confirm `recovery_required` retry reuses the stored PID.
9. Confirm Ryan/Jop see resulting queue entries only at the correct clinic. Verify browser Back cannot repeat successful POST actions.
