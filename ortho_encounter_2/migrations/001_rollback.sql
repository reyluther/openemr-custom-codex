-- Roll back Ortho Encounter 2.0 configuration.
-- Safety: abort if any LBFortho2 clinical form instance exists. This script
-- never deletes encounter data and never writes to LBFmine.

START TRANSACTION;
CREATE TEMPORARY TABLE ortho2_rollback_guard (id INT PRIMARY KEY);
INSERT INTO ortho2_rollback_guard (id)
SELECT 1 FROM DUAL WHERE EXISTS (
    SELECT 1 FROM forms WHERE formdir = 'LBFortho2'
);
INSERT INTO ortho2_rollback_guard (id) VALUES (1);

DELETE FROM layout_options WHERE form_id = 'LBFortho2';
DELETE FROM layout_group_properties WHERE grp_form_id = 'LBFortho2';
DELETE FROM list_options WHERE list_id LIKE 'ortho2_%';

DROP TEMPORARY TABLE ortho2_rollback_guard;
COMMIT;
