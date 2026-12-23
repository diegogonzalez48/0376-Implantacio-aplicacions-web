#!/usr/bin/env bash
# Còpia coherent de Nextcloud: base, dades, configuració i aplicacions, amb el servei en manteniment.
#   sudo copia-nuvol.sh /srv/www/nextcloud /srv/copies
set -euo pipefail
lloc=${1:?Falta el directori de Nextcloud}; desti=${2:?Falta el directori de destí}
umask 077
occ() { sudo -u www-data php "$lloc/occ" "$@"; }
nom="nuvol-$(date +%F-%H%M%S)"; dir="$desti/$nom"; mkdir -p "$dir"
dades=$(occ config:system:get datadirectory); base=$(occ config:system:get dbname)

occ maintenance:mode --on
trap 'occ maintenance:mode --off' EXIT       # passi el que passi, el servei torna
mariadb-dump --single-transaction --default-character-set=utf8mb4 "$base" | gzip > "$dir/base.sql.gz"
gzip -t "$dir/base.sql.gz"
tar -czf "$dir/dades.tar.gz" -C "$dades" .
tar -czf "$dir/config.tar.gz" -C "$lloc" config themes apps
( cd "$dir" && sha256sum -- * > SHA256SUMS )
du -sh "$dir"
