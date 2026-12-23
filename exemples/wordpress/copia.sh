#!/usr/bin/env bash
# Còpia completa d'un WordPress: base de dades, contingut i configuració.
#   sudo copia.sh /srv/www/wordpress /srv/copies
set -euo pipefail
lloc=${1:?Falta el directori de WordPress}; desti=${2:?Falta el directori de destí}
umask 077
nom="wp-$(date +%F-%H%M%S)"
feina=$(mktemp -d); trap 'rm -rf "$feina"' EXIT
chown www-data: "$feina"
wp() { sudo -u www-data wp --path="$lloc" "$@"; }

wp core version > "$feina/versio.txt"
wp db export - --single-transaction --skip-add-locks > "$feina/base.sql"
tail -n 3 "$feina/base.sql" | grep -q 'Dump completed' || { echo "La còpia de la base és incompleta" >&2; exit 1; }
cp "$lloc/wp-config.php" "$feina/"

mkdir -p "$desti"
tar -czf "$desti/$nom.tar.gz" -C "$feina" versio.txt base.sql wp-config.php -C "$lloc" wp-content
( cd "$desti" && sha256sum "$nom.tar.gz" > "$nom.tar.gz.sha256" )
echo "$desti/$nom.tar.gz"
