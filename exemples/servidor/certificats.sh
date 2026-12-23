#!/usr/bin/env bash
# Crea una autoritat de certificació de laboratori i un certificat per a cada nom: certificats.sh nom…
set -euo pipefail
(( $# )) || { echo "Ús: $0 nom.empresa.lab…" >&2; exit 2; }
umask 077                                   # les claus, només per a qui les crea
mkdir -p ca certs

if [[ ! -f ca/ca.key ]]; then
  openssl req -x509 -newkey ec -pkeyopt ec_paramgen_curve:P-256 -noenc -days 825 \
    -keyout ca/ca.key -out ca/ca.crt -subj "/O=empresa.lab/CN=CA de laboratori" \
    -addext "basicConstraints=critical,CA:TRUE" -addext "keyUsage=critical,keyCertSign,cRLSign" 2>/dev/null
fi

for nom in "$@"; do
  openssl req -newkey ec -pkeyopt ec_paramgen_curve:P-256 -noenc \
    -keyout "certs/$nom.key" -out "certs/$nom.csr" -subj "/CN=$nom" 2>/dev/null
  openssl x509 -req -in "certs/$nom.csr" -CA ca/ca.crt -CAkey ca/ca.key -days 200 -out "certs/$nom.crt" \
    -extfile <(printf 'subjectAltName=DNS:%s\nextendedKeyUsage=serverAuth\nbasicConstraints=CA:FALSE\n' "$nom") 2>/dev/null
  rm "certs/$nom.csr"
  openssl verify -CAfile ca/ca.crt "certs/$nom.crt"
done
