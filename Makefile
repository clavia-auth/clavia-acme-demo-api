# The demo API's Docker steps. Clavia must be up first: it creates the clavia-edge network (see README.md).
PHP = docker compose exec acme-php

.PHONY: setup up down install provision grant shell logs check test lint analyse arch reset

# Certificates, /etc/hosts and, on macOS, the loopback alias (asks for sudo).
setup:
	./setup.sh

# Caddy, PHP-FPM and Redis.
up:
	@mkdir -p var && touch var/api.env
	docker compose up -d --build

down:
	docker compose down

install:
	$(PHP) composer install

# Make Clavia match the demo: the API, its roles, its clients and its people. The clients' secrets land in
# var/api.env (read by this stack) and var/app.env (for the Next.js application), and the API's client is given its
# stake in the API. Then the API's container is restarted, since it reads var/api.env when it starts.
# ROTATE=1 gives the clients that already exist a new secret: the way to fill var/api.env and var/app.env for
# clients made before those files existed, since a secret is handed out once.
#
# Twice on purpose: the first pass makes the API's own client, the grants let it speak for the API, and the second
# pass — now that the container has those credentials — writes the relationships that need them.
provision: up
	$(PHP) bin/acme acme:provision $(if $(ROTATE),--rotate-secrets)
	./bin/grant-client
	docker compose up -d --force-recreate acme-php
	$(PHP) bin/acme acme:provision
	docker compose up -d --force-recreate acme-php

# The grants alone, when the API answers 401 after a Clavia reset.
grant:
	./bin/grant-client

shell:
	$(PHP) sh

logs:
	docker compose logs -f

# PHPCS, Psalm, deptrac and PHPUnit, as CI runs them.
check:
	$(PHP) composer check

test:
	$(PHP) composer test

lint:
	$(PHP) composer cs-check

analyse:
	$(PHP) composer static-analysis

arch:
	$(PHP) composer arch

# Forget the containers and Redis' data.
reset:
	docker compose down --volumes
