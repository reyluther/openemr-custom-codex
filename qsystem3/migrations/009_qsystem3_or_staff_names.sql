-- Remember reusable OR staff names for the OR Tech preparation form.

CREATE TABLE qsystem3_or_staff_names (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name_category VARCHAR(32) NOT NULL,
    display_name VARCHAR(120) NOT NULL,
    normalized_name VARCHAR(120) NOT NULL,
    created_by VARCHAR(255) NOT NULL,
    created_at DATETIME(6) NOT NULL,
    last_used_at DATETIME(6) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_qsystem3_or_staff_name (name_category, normalized_name),
    KEY ix_qsystem3_or_staff_recent (name_category, last_used_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
