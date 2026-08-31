-- Read-only verification queries for Ortho Encounter 2.0.
SELECT grp_form_id, grp_title, grp_mapping, grp_columns, grp_size
FROM layout_group_properties
WHERE grp_form_id = 'LBFortho2' AND grp_group_id = '';

SELECT COUNT(*) AS group_rows
FROM layout_group_properties WHERE grp_form_id = 'LBFortho2';

SELECT COUNT(*) AS field_rows,
       SUM(uor = 2) AS required_fields,
       MAX(CHAR_LENGTH(field_id)) AS longest_field_id
FROM layout_options WHERE form_id = 'LBFortho2';

SELECT COUNT(*) AS option_rows, COUNT(DISTINCT list_id) AS option_lists
FROM list_options WHERE list_id LIKE 'ortho2_%';

SELECT field_id, COUNT(*) AS definitions
FROM layout_options WHERE form_id = 'LBFortho2'
GROUP BY field_id HAVING COUNT(*) <> 1;

SELECT field_id, list_id
FROM layout_options lo
WHERE form_id = 'LBFortho2' AND list_id <> ''
  AND list_id <> 'yesno'
  AND NOT EXISTS (
      SELECT 1 FROM list_options li
      WHERE li.list_id = lo.list_id AND li.activity = 1
  );

-- These counts/hashes demonstrate that legacy configuration and code-facing
-- identifiers remain present. Capture before and after installation.
SELECT COUNT(*) AS legacy_groups
FROM layout_group_properties WHERE grp_form_id = 'LBFmine';
SELECT COUNT(*) AS legacy_fields
FROM layout_options WHERE form_id = 'LBFmine';
SELECT COUNT(*) AS legacy_instances
FROM forms WHERE formdir = 'LBFmine';
