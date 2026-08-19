-- Append-only audit trail for qsystem3 patient search and summary access.
-- Contains identifiers and minimal operational metadata only; never clinical content.

CREATE TABLE qsystem3_patient_access_audit (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    patient_pid BIGINT UNSIGNED NULL,
    actor_user_id BIGINT UNSIGNED NOT NULL,
    actor_username VARCHAR(255) NOT NULL,
    action VARCHAR(64) NOT NULL,
    route_context VARCHAR(120) NOT NULL,
    metadata JSON NULL,
    created_at DATETIME(6) NOT NULL,
    PRIMARY KEY (id),
    KEY ix_qsystem3_patient_audit_patient_time (patient_pid, created_at),
    KEY ix_qsystem3_patient_audit_actor_time (actor_user_id, created_at),
    KEY ix_qsystem3_patient_audit_action_time (action, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
