UPDATE qsystem3_locations
SET location_code = 'san-mateo-multicare',
    display_name = 'San Mateo Multicare',
    updated_at = NOW(6)
WHERE location_code = 'santiago-medical-city' AND openemr_facility_id = 4;

ALTER TABLE qsystem3_locations
    DROP INDEX uq_qsystem3_location_openemr_facility,
    DROP COLUMN openemr_facility_id;
