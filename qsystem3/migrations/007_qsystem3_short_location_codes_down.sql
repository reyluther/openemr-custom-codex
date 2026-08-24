UPDATE qsystem3_locations
SET location_code = 'dvmc-bone-joints', updated_at = NOW(6)
WHERE location_code = 'dvmc';

UPDATE qsystem3_locations
SET location_code = 'santiago-medical-city', updated_at = NOW(6)
WHERE location_code = 'smc';
