#!/usr/bin/env bash
set -euo pipefail

container="${1:-development-easy_openemr_1}"
source_path="/openemr/sites/default/LBF/LBFortho2.plugin.php"
target_path="/var/www/localhost/htdocs/openemr/sites/default/LBF/LBFortho2.plugin.php"

if ! docker exec "$container" test -e "$target_path"; then
    echo "Plugin is already absent"
    exit 0
fi

source_hash="$(docker exec "$container" sha256sum "$source_path" | awk '{print $1}')"
target_hash="$(docker exec "$container" sha256sum "$target_path" | awk '{print $1}')"
if [[ "$source_hash" != "$target_hash" ]]; then
    echo "Refusing to remove a plugin that differs from the packaged copy" >&2
    exit 1
fi

docker exec "$container" rm "$target_path"
echo "Removed $target_path"
