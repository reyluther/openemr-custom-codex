DROP TABLE qsystem3_public_intake_events;
DROP TABLE qsystem3_pending_patient_history;
ALTER TABLE qsystem3_pending_patients
    ADD KEY ix_qsystem3_pending_location (location_id),
    DROP KEY ix_qsystem3_pending_location_status,
    DROP KEY uq_qsystem3_pending_idempotency,
    DROP KEY uq_qsystem3_pending_reference,
    DROP COLUMN updated_at,
    DROP COLUMN recovery_message,
    DROP COLUMN resolution_actor_username,
    DROP COLUMN resolution_decision,
    DROP COLUMN resolved_patient_pid,
    DROP COLUMN possible_duplicate,
    DROP COLUMN version,
    DROP COLUMN idempotency_key,
    DROP COLUMN public_reference;
