-- Remove the History extension only if no saved LBF data uses its fields.
START TRANSACTION;
CREATE TEMPORARY TABLE ortho2_history_rollback_guard (id INT PRIMARY KEY);
INSERT INTO ortho2_history_rollback_guard (id)
SELECT 1 FROM DUAL WHERE EXISTS (
    SELECT 1 FROM lbf_data d
    JOIN forms f ON f.form_id=d.form_id AND f.formdir='LBFortho2'
    WHERE d.field_id IN (
        'ortho2_pmh_conditions','ortho2_pmh_custom','ortho2_current_meds',
        'ortho2_social_smoking','ortho2_social_vape','ortho2_social_alcohol'
    )
);
INSERT INTO ortho2_history_rollback_guard (id) VALUES (1);

DELETE FROM layout_options WHERE form_id='LBFortho2' AND field_id IN (
    'ortho2_pmh_conditions','ortho2_pmh_custom','ortho2_current_meds',
    'ortho2_social_smoking','ortho2_social_vape','ortho2_social_alcohol'
);
DELETE FROM layout_group_properties WHERE grp_form_id='LBFortho2' AND grp_group_id IN ('11','12');
DELETE FROM list_options WHERE list_id='ortho2_ortho_comorb';

DROP TEMPORARY TABLE ortho2_history_rollback_guard;
COMMIT;
