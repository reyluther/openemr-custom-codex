-- Bind each qsystem3 clinic to one canonical OpenEMR facility.
-- No foreign key targets the OpenEMR-owned facility table.

ALTER TABLE qsystem3_locations
    ADD COLUMN openemr_facility_id BIGINT UNSIGNED NULL AFTER id,
    ADD UNIQUE KEY uq_qsystem3_location_openemr_facility (openemr_facility_id);

UPDATE qsystem3_locations
SET openemr_facility_id = 3,
    location_code = 'dvmc-bone-joints',
    display_name = 'DVMCi Bone and Joint Clinic',
    updated_at = NOW(6)
WHERE location_code = 'dvmc-bone-joints';

UPDATE qsystem3_locations
SET openemr_facility_id = 4,
    location_code = 'santiago-medical-city',
    display_name = 'Santiago Medical City',
    updated_at = NOW(6)
WHERE location_code = 'san-mateo-multicare';

ALTER TABLE qsystem3_locations
    MODIFY openemr_facility_id BIGINT UNSIGNED NOT NULL;
