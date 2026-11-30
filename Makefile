# The demo API's Docker steps. Clavia must be up first: it creates the clavia-edge network (see README.md).
PHP = docker compose exec acme-php

.PHONY: setup up down install provision shell logs check test lint analyse arch reset

# Certificates, /etc/hosts and, on macOS, the loopback alias (asks for sudo).
setup:
	./setup.sh

# Caddy, PHP-FPM and Redis.
up:
	docker compose up -d --build

down:
	docker compose down

install:
	$(PHP) composer install

# Make Clavia match the demo (the API, its roles, its clients); secrets land in var/credentials.env.
provision:
	$(PHP) bin/acme acme:provision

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
