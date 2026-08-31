-- Ortho Encounter 2.0 - clone-based initial installation
-- Target schema: OpenEMR 7.0.3-dev
--
-- Copies the current LBFmine configuration into an independent LBFortho2
-- namespace. LBFmine is read only in this migration. Historical encounters,
-- field IDs, shared option lists, and ORtech are not modified.

START TRANSACTION;

CREATE TEMPORARY TABLE ortho2_clone_guard (id INT PRIMARY KEY);

-- Abort if the source form is missing or if anything already occupies the
-- target namespace. The second insert raises a duplicate-key error whenever
-- the first insert detects an unsafe state.
INSERT INTO ortho2_clone_guard (id)
SELECT 1 FROM DUAL WHERE
    NOT EXISTS (
        SELECT 1 FROM layout_group_properties
        WHERE grp_form_id = 'LBFmine' AND grp_group_id = ''
    ) OR
    NOT EXISTS (
        SELECT 1 FROM layout_options WHERE form_id = 'LBFmine'
    ) OR
    EXISTS (
        SELECT 1 FROM layout_group_properties WHERE grp_form_id = 'LBFortho2'
    ) OR
    EXISTS (
        SELECT 1 FROM layout_options WHERE form_id = 'LBFortho2'
    ) OR
    EXISTS (
        SELECT 1 FROM forms WHERE formdir = 'LBFortho2'
    );
INSERT INTO ortho2_clone_guard (id) VALUES (1);

INSERT INTO layout_group_properties (
    grp_form_id, grp_group_id, grp_title, grp_subtitle, grp_mapping,
    grp_seq, grp_activity, grp_repeats, grp_columns, grp_size,
    grp_issue_type, grp_aco_spec, grp_save_close, grp_init_open,
    grp_referrals, grp_unchecked, grp_services, grp_products, grp_diags,
    grp_last_update
)
SELECT
    'LBFortho2', grp_group_id,
    CASE
        WHEN grp_group_id = '' THEN 'Ortho Encounter 2.0'
        ELSE grp_title
    END,
    grp_subtitle, grp_mapping, grp_seq, grp_activity, grp_repeats,
    grp_columns, grp_size, grp_issue_type, grp_aco_spec, grp_save_close,
    grp_init_open, grp_referrals, grp_unchecked, grp_services, grp_products,
    grp_diags, CURRENT_TIMESTAMP
FROM layout_group_properties
WHERE grp_form_id = 'LBFmine';

INSERT INTO layout_options (
    form_id, field_id, group_id, title, seq, data_type, uor, fld_length,
    max_length, list_id, titlecols, datacols, default_value, edit_options,
    description, fld_rows, list_backup_id, source, conditions, validation,
    codes
)
SELECT
    'LBFortho2', field_id, group_id, title, seq, data_type, uor, fld_length,
    max_length, list_id, titlecols, datacols, default_value, edit_options,
    description, fld_rows, list_backup_id, source, conditions, validation,
    codes
FROM layout_options
WHERE form_id = 'LBFmine';

DROP TEMPORARY TABLE ortho2_clone_guard;
COMMIT;
