#!/usr/bin/env bash
# Local https for the demo: certificates from mkcert, and the lines to add to /etc/hosts. It changes nothing outside
# this directory; the privileged steps are printed for you to run.
set -euo pipefail
cd "$(dirname "$0")"

command -v mkcert >/dev/null || { echo "mkcert is required: https://github.com/FiloSottile/mkcert" >&2; exit 1; }

mkdir -p certs
mkcert -cert-file certs/acme.pem -key-file certs/acme-key.pem "*.acme.test" acme.test
cp "$(mkcert -CAROOT)/rootCA.pem" certs/rootCA.pem

# The network Clavia and the demo share (compose.yaml, deploy/clavia-edge.override.yml).
if command -v docker >/dev/null; then
  docker network inspect acme-edge >/dev/null 2>&1 || docker network create acme-edge >/dev/null
fi

bind="${ACME_BIND_ADDRESS:-127.0.0.2}"
cat <<MSG

Certificates written to certs/. Now, once:

  1. Names (/etc/hosts):
       ${bind} app.acme.test api.acme.test

  2. macOS only, 127.0.0.2 is not a loopback address until you add it:
       sudo ifconfig lo0 alias ${bind} up

  3. Trust, for commands you run on the host (the containers already use certs/rootCA.pem); for the Next.js app
     set NODE_EXTRA_CA_CERTS to the same file:
       export CLAVIA_CA_BUNDLE="\$PWD/certs/rootCA.pem"

  4. Clavia on the shared network, from the Clavia checkout (once), and pin its published ports to 127.0.0.1 in
     Clavia's .env so both can use 443:   CLAVIA_HTTP_PORT=127.0.0.1:80   CLAVIA_HTTPS_PORT=127.0.0.1:443
       docker compose -f docker-compose.yml -f ../clavia-acme-demo-api/deploy/clavia-edge.override.yml up -d caddy php

Then: docker compose up -d --build, and see README.md.
MSG
