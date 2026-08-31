#!/usr/bin/env bash
set -euo pipefail

container="${1:-development-easy_openemr_1}"
source_path="/openemr/sites/default/LBF/LBFortho2.plugin.php"
target_path="/var/www/localhost/htdocs/openemr/sites/default/LBF/LBFortho2.plugin.php"

if docker exec "$container" test -e "$target_path"; then
    source_hash="$(docker exec "$container" sha256sum "$source_path" | awk '{print $1}')"
    target_hash="$(docker exec "$container" sha256sum "$target_path" | awk '{print $1}')"
    if [[ "$source_hash" == "$target_hash" ]]; then
        echo "Plugin is already installed and current"
        exit 0
    fi
    echo "Refusing to overwrite a different existing $target_path" >&2
    exit 1
fi

docker exec "$container" cp "$source_path" "$target_path"
docker exec "$container" chmod 0644 "$target_path"
docker exec "$container" php -l "$target_path"
echo "Installed $target_path"
