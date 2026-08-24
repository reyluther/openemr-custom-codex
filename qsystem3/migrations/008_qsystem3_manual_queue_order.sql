-- Doctor-controlled ordering. A populated position overrides automatic priority scheduling.

ALTER TABLE qsystem3_queue_entries
    ADD COLUMN manual_position BIGINT UNSIGNED NULL AFTER priority_weight,
    ADD INDEX idx_qsystem3_manual_queue (provider_id, location_id, active, manual_position);
