ALTER TABLE qsystem3_queue_entries
    DROP INDEX idx_qsystem3_manual_queue,
    DROP COLUMN manual_position;
