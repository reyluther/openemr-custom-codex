-- Enforce one current called patient per provider/location at the database boundary.

ALTER TABLE qsystem3_queue_entries
    ADD COLUMN called_slot_key VARCHAR(128) GENERATED ALWAYS AS (
        CASE WHEN active = 1 AND state = 'called' THEN CONCAT(provider_id, ':', location_id) ELSE NULL END
    ) STORED AFTER active_identity_key,
    ADD UNIQUE KEY uq_qsystem3_called_slot (called_slot_key);
