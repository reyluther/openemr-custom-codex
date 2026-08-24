-- Short, stable facility codes used in public and staff URLs.

UPDATE qsystem3_locations
SET location_code = 'dvmc', updated_at = NOW(6)
WHERE location_code = 'dvmc-bone-joints';

UPDATE qsystem3_locations
SET location_code = 'smc', updated_at = NOW(6)
WHERE location_code = 'santiago-medical-city';
