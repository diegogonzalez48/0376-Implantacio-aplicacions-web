#!/usr/bin/env bash
# Proves del que ha d'anar bé i del que s'ha de denegar a web01: comprova.sh [ca.crt]
set -uo pipefail
ca=${1:-/usr/local/share/ca-certificates/empresa-lab.crt}
errors=0

espera() {   # espera CODI URL [descripció]
  local codi
  codi=$(curl --silent --output /dev/null --max-time 10 --cacert "$ca" --write-out '%{http_code}' "$2")
  if [[ $codi == "$1" ]]; then echo "BÉ    $codi  $2"; else echo "MAL   $codi  $2 (s'esperava $1)"; errors=$((errors + 1)); fi
}

espera 301 http://www.empresa.lab/
espera 200 https://www.empresa.lab/
espera 403 https://www.empresa.lab/wp-config.php
espera 403 https://www.empresa.lab/.git/config
espera 403 https://www.empresa.lab/wp-content/uploads/prova.php
espera 403 https://www.empresa.lab/xmlrpc.php
espera 200 https://wiki.empresa.lab/doku.php
espera 403 https://wiki.empresa.lab/data/pages/wiki/welcome.txt
espera 403 https://wiki.empresa.lab/conf/local.php
exit $(( errors > 0 ))
