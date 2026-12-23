#!/usr/bin/env bash
# Restaura una còpia de copia.sh en un ALTRE directori, amb una ALTRA base i un ALTRE nom de lloc:
#   sudo restaura.sh /srv/copies/wp-….tar.gz /srv/www/prova wordpress_prova https://prova.empresa.lab
# Abans: directori amb el nucli de WordPress de la mateixa versió, i base buida accessible amb el compte de wp-config.php.
set -euo pipefail
copia=${1:?Falta la còpia}; lloc=${2:?Falta el directori}; base=${3:?Falta la base}; url=${4:?Falta l\'adreça}
[[ -f $lloc/wp-config.php ]] && { echo "$lloc ja té un WordPress configurat: no el toco" >&2; exit 1; }
( cd "$(dirname "$copia")" && sha256sum --check --quiet "$(basename "$copia").sha256" )
wp() { sudo -u www-data wp --path="$lloc" "$@"; }

rm -rf "${lloc:?}/wp-content"
tar -xzf "$copia" -C "$lloc" wp-content wp-config.php
chown -R www-data: "$lloc/wp-content"; chown root:www-data "$lloc/wp-config.php"; chmod 640 "$lloc/wp-config.php"
sed -i "s/define( *'DB_NAME', *'[^']*' *)/define( 'DB_NAME', '$base' )/" "$lloc/wp-config.php"
tar -xzOf "$copia" base.sql | wp db import -
abans=$(wp option get home)
wp search-replace "$abans" "$url" --all-tables --precise --report-changed-only
wp option update blog_public 0                # la còpia no ha de sortir als cercadors
echo "Restaurat a $url. Continguts: $(wp post list --post_type=any --format=count)"
