-- Read-only verification for migration 002_history_sections.sql.
SELECT grp_group_id,grp_title,grp_subtitle
FROM layout_group_properties
WHERE grp_form_id='LBFortho2' AND grp_group_id IN ('11','12')
ORDER BY grp_group_id;

SELECT field_id,group_id,title,data_type,list_id,edit_options
FROM layout_options
WHERE form_id='LBFortho2' AND group_id IN ('11','12')
ORDER BY group_id,seq;

SELECT COUNT(*) AS comorbidity_options
FROM list_options
WHERE list_id='ortho2_ortho_comorb' AND activity=1;

SELECT COUNT(*) AS lbfmine_extension_fields
FROM layout_options
WHERE form_id='LBFmine' AND field_id LIKE 'ortho2_%';
