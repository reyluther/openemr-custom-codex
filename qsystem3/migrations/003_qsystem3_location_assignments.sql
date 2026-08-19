-- Editable qsystem3 locations and append-only staff/location assignment history.

ALTER TABLE qsystem3_locations
    ADD COLUMN description VARCHAR(500) NULL AFTER display_name,
    ADD COLUMN display_order INT NOT NULL DEFAULT 100 AFTER workflow_type,
    ADD COLUMN version INT UNSIGNED NOT NULL DEFAULT 1 AFTER active,
    ADD KEY ix_qsystem3_locations_display (active, display_order, display_name);

CREATE TABLE qsystem3_user_locations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    username VARCHAR(255) NOT NULL,
    location_id BIGINT UNSIGNED NOT NULL,
    assignment_role VARCHAR(32) NOT NULL,
    active TINYINT(1) NOT NULL DEFAULT 1,
    active_identity_key VARCHAR(512) GENERATED ALWAYS AS (
        CASE WHEN active = 1 THEN CONCAT(username, ':', location_id, ':', assignment_role) ELSE NULL END
    ) STORED,
    version INT UNSIGNED NOT NULL DEFAULT 1,
    created_by VARCHAR(255) NOT NULL,
    created_at DATETIME(6) NOT NULL,
    updated_by VARCHAR(255) NOT NULL,
    updated_at DATETIME(6) NOT NULL,
    deactivated_by VARCHAR(255) NULL,
    deactivated_at DATETIME(6) NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_qsystem3_user_locations_active (active_identity_key),
    CONSTRAINT fk_qsystem3_user_location_location FOREIGN KEY (location_id) REFERENCES qsystem3_locations (id),
    KEY ix_qsystem3_user_locations_user (username, active),
    KEY ix_qsystem3_user_locations_location (location_id, active),
    KEY ix_qsystem3_user_locations_role (assignment_role, active),
    KEY ix_qsystem3_user_locations_history (username, location_id, assignment_role, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE qsystem3_admin_audit (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    actor_username VARCHAR(255) NOT NULL,
    action VARCHAR(64) NOT NULL,
    entity_type VARCHAR(32) NOT NULL,
    entity_id BIGINT UNSIGNED NULL,
    location_id BIGINT UNSIGNED NULL,
    metadata JSON NULL,
    created_at DATETIME(6) NOT NULL,
    PRIMARY KEY (id),
    CONSTRAINT fk_qsystem3_admin_audit_location FOREIGN KEY (location_id) REFERENCES qsystem3_locations (id),
    KEY ix_qsystem3_admin_audit_actor_time (actor_username, created_at),
    KEY ix_qsystem3_admin_audit_entity_time (entity_type, entity_id, created_at),
    KEY ix_qsystem3_admin_audit_location_time (location_id, created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE qsystem3_patient_access_audit
    ADD COLUMN location_id BIGINT UNSIGNED NULL AFTER actor_username,
    ADD CONSTRAINT fk_qsystem3_patient_audit_location FOREIGN KEY (location_id) REFERENCES qsystem3_locations (id),
    ADD KEY ix_qsystem3_patient_audit_location_time (location_id, created_at);
