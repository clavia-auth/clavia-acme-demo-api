# Clavia Acme demo: the API

The resource server of **Acme Expenses**, a demonstration of [Clavia](https://github.com/clavia-auth/clavia): sign in,
roles, and business decisions by OpenFGA, from a fresh Clavia install to sign-out. A PHP 8.5 API (Mezzio, hexagonal,
checked by deptrac) on [`clavia-auth/clavia-php`](https://github.com/clavia-auth/clavia-php). The front end is
[clavia-acme-demo-app](https://github.com/clavia-auth/clavia-acme-demo-app).

**Status: walking skeleton.** Today: protected resource metadata (RFC 9728), `GET /v1/me`, and `acme:provision`, which
defines this API, its roles and both clients at Clavia. Expense reports, OpenFGA decisions and step-up come next.

| Where | What |
|---|---|
| [docs/configuration.md](docs/configuration.md) | How the API and the clients are defined at Clavia, field by field, and why |
| [docs/openapi/acme-api.yaml](docs/openapi/acme-api.yaml) | The API's contract; a test keeps it equal to the routes |
| `bin/acme acme:provision [--rotate-secrets]` | Creates or updates the API, roles and clients through the Management API |

## Run it locally (https)

1. A running Clavia with the Management API registered, and its administrator's machine client (the credentials of a
   client allowed to manage: `CLAVIA_MANAGEMENT_CLIENT_ID`, `CLAVIA_MANAGEMENT_CLIENT_SECRET`).
2. `./setup.sh` (mkcert certificates, the shared `acme-edge` network), then do what it prints: the `/etc/hosts` lines, and
   putting Clavia's Caddy and PHP on that network with `deploy/clavia-edge.override.yml`. Both stacks publish port 443,
   Clavia on `127.0.0.1` (pin `CLAVIA_HTTPS_PORT=127.0.0.1:443` in its `.env`) and the demo on `127.0.0.2`.
3. `docker compose up -d --build`, `docker compose exec acme-php composer install`.
4. `docker compose exec acme-php bin/acme acme:provision`: client ids and secrets land in `var/credentials.env`.
5. Put the API's id and secret in `.env` (`CLAVIA_API_CLIENT_ID`, `CLAVIA_API_CLIENT_SECRET`), restart `acme-php`, and fill the
   app's `.env.local` from the same file.

`composer check` runs PHPCS (PSR-12, 120 columns), Psalm level 1, deptrac and PHPUnit; CI runs it on PHP 8.5.

## Licence

BSD 3-Clause, see [LICENSE](LICENSE).
