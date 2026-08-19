-- qsystem3 rollback. This affects qsystem3-owned tables only.
-- Apply only through an approved deployment process; this file is not web-runnable.

DROP TABLE IF EXISTS qsystem3_scheduler_state;
DROP TABLE IF EXISTS qsystem3_asc_items;
DROP TABLE IF EXISTS qsystem3_queue_events;
DROP TABLE IF EXISTS qsystem3_queue_entries;
DROP TABLE IF EXISTS qsystem3_pending_patients;
DROP TABLE IF EXISTS qsystem3_settings;
DROP TABLE IF EXISTS qsystem3_locations;
