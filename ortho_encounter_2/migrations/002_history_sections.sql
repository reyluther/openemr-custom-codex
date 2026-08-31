-- Add Past Medical History and Personal Social History to LBFortho2.
-- LBFmine is not referenced by any write statement.

START TRANSACTION;
CREATE TEMPORARY TABLE ortho2_history_guard (id INT PRIMARY KEY);
INSERT INTO ortho2_history_guard (id)
SELECT 1 FROM DUAL WHERE
    NOT EXISTS (SELECT 1 FROM layout_group_properties WHERE grp_form_id='LBFortho2' AND grp_group_id='') OR
    EXISTS (SELECT 1 FROM layout_group_properties WHERE grp_form_id='LBFortho2' AND grp_group_id IN ('11','12')) OR
    EXISTS (SELECT 1 FROM layout_options WHERE form_id='LBFortho2' AND field_id IN (
        'ortho2_pmh_conditions','ortho2_pmh_custom','ortho2_current_meds',
        'ortho2_social_smoking','ortho2_social_vape','ortho2_social_alcohol'
    )) OR
    EXISTS (SELECT 1 FROM list_options WHERE list_id='ortho2_ortho_comorb');
INSERT INTO ortho2_history_guard (id) VALUES (1);

INSERT INTO list_options (list_id,option_id,title,seq,is_default,activity) VALUES
('ortho2_ortho_comorb','diabetes','Diabetes mellitus',10,0,1),
('ortho2_ortho_comorb','hypertension','Hypertension',20,0,1),
('ortho2_ortho_comorb','cardiac','Cardiac disease',30,0,1),
('ortho2_ortho_comorb','renal','Chronic kidney disease',40,0,1),
('ortho2_ortho_comorb','osteoporosis','Osteoporosis / Osteopenia',50,0,1),
('ortho2_ortho_comorb','inflammatory_arthritis','Rheumatoid / Inflammatory arthritis',60,0,1),
('ortho2_ortho_comorb','gout','Gout',70,0,1),
('ortho2_ortho_comorb','obesity','Obesity',80,0,1),
('ortho2_ortho_comorb','vascular','Peripheral vascular disease',90,0,1),
('ortho2_ortho_comorb','neuropathy','Peripheral neuropathy',100,0,1),
('ortho2_ortho_comorb','bleeding_anticoagulant','Bleeding disorder / Anticoagulant therapy',110,0,1),
('ortho2_ortho_comorb','malignancy','History of malignancy',120,0,1),
('ortho2_ortho_comorb','msk_infection','Previous musculoskeletal infection',130,0,1);

INSERT INTO layout_group_properties
(grp_form_id,grp_group_id,grp_title,grp_subtitle,grp_mapping,grp_seq,grp_activity,grp_repeats,grp_columns,grp_size,grp_issue_type,grp_aco_spec,grp_save_close,grp_init_open,grp_referrals,grp_unchecked,grp_services,grp_products,grp_diags,grp_last_update)
SELECT 'LBFortho2','11','Past Medical History',
       'Orthopedically significant conditions and current medications.',
       grp_mapping,10,1,0,grp_columns,grp_size,'','',0,1,0,0,'','','',CURRENT_TIMESTAMP
FROM layout_group_properties
WHERE grp_form_id='LBFortho2' AND grp_group_id='1'
UNION ALL
SELECT 'LBFortho2','12','Personal Social History',
       'Selected items are added to the native Medical Problems list.',
       grp_mapping,20,1,0,grp_columns,grp_size,'','',0,1,0,0,'','','',CURRENT_TIMESTAMP
FROM layout_group_properties
WHERE grp_form_id='LBFortho2' AND grp_group_id='1';

INSERT INTO layout_options
(form_id,field_id,group_id,title,seq,data_type,uor,fld_length,max_length,list_id,titlecols,datacols,default_value,edit_options,description,fld_rows,list_backup_id,source,conditions,validation,codes)
VALUES
('LBFortho2','ortho2_pmh_conditions','11','Orthopedically Significant Comorbidities',10,21,1,1,0,'ortho2_ortho_comorb',1,3,'','P','Selected conditions are added to native Medical Problems when the form is saved.',0,'','F',NULL,NULL,''),
('LBFortho2','ortho2_pmh_custom','11','Other / Custom Conditions',20,3,1,70,0,'',1,3,'','P','Enter one condition per line. Use Add Custom Condition for a new bullet.',5,'','F',NULL,NULL,''),
('LBFortho2','ortho2_current_meds','11','Current Medications',30,3,1,70,0,'',1,3,'','P','Medication name with optional dose. Added to the native Medication list on save.',5,'','F',NULL,NULL,''),
('LBFortho2','ortho2_social_smoking','12','Smoking',10,21,1,1,0,'',1,3,'','P','Adds Tobacco smoking to native Medical Problems when checked and saved.',0,'','F',NULL,NULL,''),
('LBFortho2','ortho2_social_vape','12','Vape',20,21,1,1,0,'',1,3,'','P','Adds Vaping / electronic cigarette use to native Medical Problems when checked and saved.',0,'','F',NULL,NULL,''),
('LBFortho2','ortho2_social_alcohol','12','Alcohol',30,21,1,1,0,'',1,3,'','P','Adds Alcohol use to native Medical Problems when checked and saved.',0,'','F',NULL,NULL,'');

DROP TEMPORARY TABLE ortho2_history_guard;
COMMIT;
