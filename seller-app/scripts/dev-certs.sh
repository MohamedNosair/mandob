#!/usr/bin/env bash
# Creates a local HTTPS certificate for this machine and its current LAN address.
set -euo pipefail
cd "$(dirname "$0")/.."

command -v mkcert >/dev/null || { echo "mkcert is required: brew install mkcert" >&2; exit 1; }

lan_ip="$(ipconfig getifaddr en0 2>/dev/null || ipconfig getifaddr en1 2>/dev/null || true)"
mkdir -p certs
mkcert -cert-file certs/dev.pem -key-file certs/dev-key.pem localhost 127.0.0.1 ::1 ${lan_ip:+"$lan_ip"}

echo "Phone address:  https://${lan_ip:-<this machine>}:4173  (npm run build && npm run preview)"
echo "Install this root certificate on the phone first: $(mkcert -CAROOT)/rootCA.pem"
