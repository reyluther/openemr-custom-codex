-- Reusable operative-technique text for the OR Tech preparation form.

CREATE TABLE qsystem3_operative_technique_templates (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    title VARCHAR(120) NOT NULL,
    normalized_title VARCHAR(120) NOT NULL,
    technique_text TEXT NOT NULL,
    created_by VARCHAR(255) NOT NULL,
    created_at DATETIME(6) NOT NULL,
    updated_at DATETIME(6) NOT NULL,
    PRIMARY KEY (id),
    UNIQUE KEY uq_qsystem3_operative_technique_title (normalized_title),
    KEY ix_qsystem3_operative_technique_updated (updated_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
