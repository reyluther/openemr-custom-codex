#!/usr/bin/env bash
set -euo pipefail

container="${1:-development-easy_mysql_1}"
database="${2:-openemr}"
output="${3:-ortho_encounter_2/backups/preinstall_configuration.sql}"

mkdir -p "$(dirname "$output")"

{
    echo "-- Ortho Encounter 2.0 pre-install configuration checkpoint"
    echo "-- Generated: $(date --iso-8601=seconds)"
    echo "-- Target form: LBFortho2; target lists: ortho2_%"
    docker exec "$container" mariadb-dump -uroot -proot "$database" \
        layout_group_properties \
        --no-create-info --skip-triggers \
        --where="grp_form_id='LBFortho2'"
    docker exec "$container" mariadb-dump -uroot -proot "$database" \
        layout_options \
        --no-create-info --skip-triggers \
        --where="form_id='LBFortho2'"
    docker exec "$container" mariadb-dump -uroot -proot "$database" \
        list_options \
        --no-create-info --skip-triggers \
        --where="list_id LIKE 'ortho2_%'"
} > "$output"

echo "Created $output"
