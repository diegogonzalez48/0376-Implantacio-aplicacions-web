#!/usr/bin/env bash
# El servidor web només pot escriure a uploads: sudo permisos.sh /srv/www/wordpress
set -euo pipefail
lloc=${1:?Falta el directori de WordPress}
chown -R root:www-data "$lloc"
find "$lloc" -type d -exec chmod 750 {} +
find "$lloc" -type f -exec chmod 640 {} +
mkdir -p "$lloc/wp-content/uploads"
chown -R www-data:www-data "$lloc/wp-content/uploads"
