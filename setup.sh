#!/usr/bin/env bash
# Local https for the demo: certificates from mkcert, the names in /etc/hosts and, on macOS, the loopback alias.
# The two privileged steps use sudo and are idempotent; ACME_SKIP_PRIVILEGED=1 prints them instead of running them.
set -euo pipefail
cd "$(dirname "$0")"

command -v mkcert >/dev/null || { echo "mkcert is required: https://github.com/FiloSottile/mkcert" >&2; exit 1; }

bind="${ACME_BIND_ADDRESS:-127.0.0.2}"
names=(app.acme.test api.acme.test)

mkdir -p certs
mkcert -cert-file certs/acme.pem -key-file certs/acme-key.pem "*.acme.test" acme.test
cp "$(mkcert -CAROOT)/rootCA.pem" certs/rootCA.pem

# Run a privileged command, or print it when asked not to.
privileged() {
  if [[ "${ACME_SKIP_PRIVILEGED:-}" == 1 ]]; then
    echo "  (skipped) $*"
  else
    sudo "$@"
  fi
}

# 1. Names: one /etc/hosts line, added only when a name is not already mapped.
missing=()
for name in "${names[@]}"; do
  grep -qE "^[[:space:]]*[^#[:space:]].*[[:space:]]${name}([[:space:]]|\$)" /etc/hosts || missing+=("$name")
done
if ((${#missing[@]})); then
  echo "Adding to /etc/hosts: ${bind} ${missing[*]}"
  if [[ "${ACME_SKIP_PRIVILEGED:-}" == 1 ]]; then
    echo "  (skipped) echo '${bind} ${missing[*]}' | sudo tee -a /etc/hosts"
  else
    echo "${bind} ${missing[*]}" | sudo tee -a /etc/hosts >/dev/null
  fi
else
  echo "/etc/hosts already maps ${names[*]}"
fi

# 2. macOS only: 127.0.0.2 is not a loopback address until it is aliased (it does not survive a reboot: run this
#    script, or `make setup`, again). Linux answers all of 127.0.0.0/8.
if [[ "$(uname)" == Darwin ]]; then
  if ifconfig lo0 | grep -q "inet ${bind} "; then
    echo "lo0 already has ${bind}"
  else
    echo "Aliasing ${bind} on lo0"
    privileged ifconfig lo0 alias "${bind}" up
  fi
fi

cat <<MSG

Done. For commands you run on the host (the containers already use certs/rootCA.pem), and for the Next.js app:
  export CLAVIA_CA_BUNDLE="\$PWD/certs/rootCA.pem"      # only for host commands; compose does not read it

Clavia must be up first (\`make up\` in its checkout: it creates the clavia-edge network this stack joins).
Then: make up install provision, and see README.md.
MSG
