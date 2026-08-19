-- qsystem3 initial schema.
-- Apply only through an approved deployment process; this file is not web-runnable.
-- No foreign keys target OpenEMR tables because OpenEMR schema ownership and
-- upgrade behavior are external to qsystem3. Patient/provider IDs are validated
-- through OpenEMR services at application boundaries.

CREATE TABLE qsystem3_locations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    location_code VARCHAR(64) NOT NULL,
    display_name VARCHAR(150) NOT NULL,
    workflow_type VARCHAR(32) NOT NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    created_at DATETIME(6) NOT NULL,
    updated_at DATETIME(6) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_qsystem3_locations_code (location_code),
    KEY ix_qsystem3_locations_workflow (workflow_type, active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE qsystem3_settings (
    setting_key VARCHAR(100) NOT NULL,
    setting_value VARCHAR(255) NOT NULL,
    updated_at DATETIME(6) NOT NULL,
    PRIMARY KEY (setting_key)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE qsystem3_pending_patients (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    patient_pid BIGINT UNSIGNED NULL,
    provider_id BIGINT UNSIGNED NOT NULL,
    location_id BIGINT UNSIGNED NOT NULL,
    language_code VARCHAR(16) NOT NULL,
    display_name_snapshot VARCHAR(255) NOT NULL,
    date_of_birth DATE NULL,
    registration_payload JSON NOT NULL,
    status VARCHAR(32) NOT NULL,
    submitted_at DATETIME(6) NOT NULL,
    reviewed_at DATETIME(6) NULL,
    reviewed_by_user_id BIGINT UNSIGNED NULL,
    PRIMARY KEY (id),
    CONSTRAINT fk_qsystem3_pending_location FOREIGN KEY (location_id) REFERENCES qsystem3_locations (id),
    KEY ix_qsystem3_pending_status (status, submitted_at),
    KEY ix_qsystem3_pending_provider_location (provider_id, location_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE qsystem3_queue_entries (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    patient_pid BIGINT UNSIGNED NOT NULL,
    provider_id BIGINT UNSIGNED NOT NULL,
    location_id BIGINT UNSIGNED NOT NULL,
    state VARCHAR(40) NOT NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    -- Active workflow identity remains reserved during lab/X-ray; callable=0
    -- excludes it from normal provider scheduling without creating a duplicate.
    callable TINYINT(1) NOT NULL DEFAULT 1,
    active_identity_key VARCHAR(128) GENERATED ALWAYS AS (
        CASE WHEN active = 1 THEN CONCAT(patient_pid, ':', provider_id, ':', location_id) ELSE NULL END
    ) STORED,
    priority_class VARCHAR(32) NOT NULL,
    priority_weight SMALLINT UNSIGNED NOT NULL,
    senior_snapshot TINYINT(1) NOT NULL DEFAULT 0,
    language_code VARCHAR(16) NOT NULL,
    display_name_snapshot VARCHAR(255) NOT NULL,
    date_of_birth_snapshot DATE NULL,
    queue_specific_data JSON NULL,
    enqueued_at DATETIME(6) NOT NULL,
    -- One logical queue entry is retained across the lab/X-ray round trip.
    lab_sent_at DATETIME(6) NULL,
    lab_returned_at DATETIME(6) NULL,
    called_at DATETIME(6) NULL,
    last_called_at DATETIME(6) NULL,
    call_attempt_count INT UNSIGNED NOT NULL DEFAULT 0,
    requeued_at DATETIME(6) NULL,
    completed_at DATETIME(6) NULL,
    cancelled_at DATETIME(6) NULL,
    version INT UNSIGNED NOT NULL DEFAULT 1,
    created_at DATETIME(6) NOT NULL,
    updated_at DATETIME(6) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_qsystem3_active_identity (active_identity_key),
    CONSTRAINT fk_qsystem3_queue_location FOREIGN KEY (location_id) REFERENCES qsystem3_locations (id),
    KEY ix_qsystem3_queue_provider_location_state (provider_id, location_id, state, active, callable),
    KEY ix_qsystem3_queue_patient (patient_pid, active),
    KEY ix_qsystem3_queue_schedule (provider_id, location_id, active, priority_class, enqueued_at),
    KEY ix_qsystem3_queue_state (state, active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE qsystem3_queue_events (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    queue_entry_id BIGINT UNSIGNED NOT NULL,
    from_state VARCHAR(40) NULL,
    to_state VARCHAR(40) NOT NULL,
    event_type VARCHAR(64) NOT NULL,
    actor_type VARCHAR(32) NOT NULL,
    actor_user_id BIGINT UNSIGNED NULL,
    reason VARCHAR(500) NULL,
    metadata JSON NULL,
    occurred_at DATETIME(6) NOT NULL,
    PRIMARY KEY (id),
    CONSTRAINT fk_qsystem3_event_queue FOREIGN KEY (queue_entry_id) REFERENCES qsystem3_queue_entries (id),
    KEY ix_qsystem3_events_queue_time (queue_entry_id, occurred_at),
    KEY ix_qsystem3_events_actor_time (actor_user_id, occurred_at),
    KEY ix_qsystem3_events_type_time (event_type, occurred_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE qsystem3_asc_items (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    queue_entry_id BIGINT UNSIGNED NOT NULL,
    procedure_name VARCHAR(255) NOT NULL,
    notes TEXT NULL,
    state VARCHAR(32) NOT NULL,
    created_at DATETIME(6) NOT NULL,
    updated_at DATETIME(6) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_qsystem3_asc_queue_entry (queue_entry_id),
    CONSTRAINT fk_qsystem3_asc_queue FOREIGN KEY (queue_entry_id) REFERENCES qsystem3_queue_entries (id),
    KEY ix_qsystem3_asc_state_time (state, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE qsystem3_scheduler_state (
    provider_id BIGINT UNSIGNED NOT NULL,
    location_id BIGINT UNSIGNED NOT NULL,
    cursor_position INT UNSIGNED NOT NULL DEFAULT 0,
    updated_at DATETIME(6) NOT NULL,
    PRIMARY KEY (provider_id, location_id),
    CONSTRAINT fk_qsystem3_scheduler_location FOREIGN KEY (location_id) REFERENCES qsystem3_locations (id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
