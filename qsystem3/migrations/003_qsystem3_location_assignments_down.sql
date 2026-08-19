-- Roll back only objects and columns owned by migration 003.

ALTER TABLE qsystem3_patient_access_audit
    DROP FOREIGN KEY fk_qsystem3_patient_audit_location,
    DROP KEY ix_qsystem3_patient_audit_location_time,
    DROP COLUMN location_id;

DROP TABLE qsystem3_admin_audit;
DROP TABLE qsystem3_user_locations;

ALTER TABLE qsystem3_locations
    DROP KEY ix_qsystem3_locations_display,
    DROP COLUMN version,
    DROP COLUMN display_order,
    DROP COLUMN description;
