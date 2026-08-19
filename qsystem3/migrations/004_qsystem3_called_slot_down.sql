-- Roll back only the called-slot objects owned by migration 004.

ALTER TABLE qsystem3_queue_entries
    DROP KEY uq_qsystem3_called_slot,
    DROP COLUMN called_slot_key;
