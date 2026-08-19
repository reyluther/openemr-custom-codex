-- Public intake idempotency and append-only pending-registration history.
ALTER TABLE qsystem3_pending_patients
    ADD COLUMN public_reference VARCHAR(40) NULL AFTER id,
    ADD COLUMN idempotency_key CHAR(64) NULL AFTER public_reference,
    ADD COLUMN version INT UNSIGNED NOT NULL DEFAULT 1 AFTER status,
    ADD COLUMN possible_duplicate TINYINT(1) NOT NULL DEFAULT 0 AFTER version,
    ADD COLUMN resolved_patient_pid BIGINT UNSIGNED NULL AFTER possible_duplicate,
    ADD COLUMN resolution_decision VARCHAR(40) NULL AFTER resolved_patient_pid,
    ADD COLUMN resolution_actor_username VARCHAR(255) NULL AFTER resolution_decision,
    ADD COLUMN recovery_message VARCHAR(255) NULL AFTER resolution_actor_username,
    ADD COLUMN updated_at DATETIME(6) NULL AFTER submitted_at,
    ADD UNIQUE KEY uq_qsystem3_pending_reference (public_reference),
    ADD UNIQUE KEY uq_qsystem3_pending_idempotency (idempotency_key),
    ADD KEY ix_qsystem3_pending_location_status (location_id, status, submitted_at);

CREATE TABLE qsystem3_pending_patient_history (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    pending_patient_id BIGINT UNSIGNED NOT NULL,
    from_status VARCHAR(40) NULL,
    to_status VARCHAR(40) NOT NULL,
    actor_type VARCHAR(32) NOT NULL,
    actor_username VARCHAR(255) NULL,
    change_summary JSON NULL,
    occurred_at DATETIME(6) NOT NULL,
    PRIMARY KEY (id),
    CONSTRAINT fk_qsystem3_pending_history FOREIGN KEY (pending_patient_id) REFERENCES qsystem3_pending_patients(id),
    KEY ix_qsystem3_pending_history_time (pending_patient_id, occurred_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE qsystem3_public_intake_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    event_type VARCHAR(64) NOT NULL,
    session_fingerprint CHAR(64) NOT NULL,
    ip_fingerprint CHAR(64) NOT NULL,
    occurred_at DATETIME(6) NOT NULL,
    PRIMARY KEY (id),
    KEY ix_qsystem3_public_session_time (session_fingerprint, occurred_at),
    KEY ix_qsystem3_public_ip_time (ip_fingerprint, occurred_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
