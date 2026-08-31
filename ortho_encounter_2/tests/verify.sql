-- Read-only verification for the clone-based Ortho Encounter 2.0.
SELECT grp_form_id, grp_title, grp_mapping, grp_columns, grp_size
FROM layout_group_properties
WHERE grp_form_id = 'LBFortho2' AND grp_group_id = '';

SELECT
    (SELECT COUNT(*) FROM layout_group_properties WHERE grp_form_id='LBFmine') AS source_groups,
    (SELECT COUNT(*) FROM layout_group_properties WHERE grp_form_id='LBFortho2') AS target_groups,
    (SELECT COUNT(*) FROM layout_options WHERE form_id='LBFmine') AS source_fields,
    (SELECT COUNT(*) FROM layout_options WHERE form_id='LBFortho2') AS target_fields;

-- Any output indicates a field-level difference other than form_id.
SELECT 'missing_or_different_in_target' AS issue, s.field_id, s.seq
FROM layout_options s
LEFT JOIN layout_options t
  ON t.form_id='LBFortho2' AND t.field_id=s.field_id AND t.seq=s.seq
WHERE s.form_id='LBFmine' AND (
    t.field_id IS NULL OR
    NOT (t.group_id <=> s.group_id AND t.title <=> s.title AND
         t.data_type <=> s.data_type AND t.uor <=> s.uor AND
         t.fld_length <=> s.fld_length AND t.max_length <=> s.max_length AND
         t.list_id <=> s.list_id AND t.titlecols <=> s.titlecols AND
         t.datacols <=> s.datacols AND t.default_value <=> s.default_value AND
         t.edit_options <=> s.edit_options AND t.description <=> s.description AND
         t.fld_rows <=> s.fld_rows AND t.list_backup_id <=> s.list_backup_id AND
         t.source <=> s.source AND t.conditions <=> s.conditions AND
         t.validation <=> s.validation AND t.codes <=> s.codes)
)
UNION ALL
SELECT 'extra_in_target', t.field_id, t.seq
FROM layout_options t
LEFT JOIN layout_options s
  ON s.form_id='LBFmine' AND s.field_id=t.field_id AND s.seq=t.seq
WHERE t.form_id='LBFortho2' AND s.field_id IS NULL;

SELECT COUNT(*) AS target_clinical_instances
FROM forms WHERE formdir='LBFortho2';
