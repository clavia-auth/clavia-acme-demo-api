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

1. A running Clavia (`make up install key migrate seed` in its checkout: it creates the `clavia-edge` network this stack
   joins). `make seed` prints the administrator machine client (the line "… machine client `<id>`, granted every
   management scope"; its secret is `dev-m2m-secret-for-local-development-only`): put them in `.env`
   (`cp .env.example .env`, `CLAVIA_MANAGEMENT_CLIENT_ID`, `CLAVIA_MANAGEMENT_CLIENT_SECRET`). Not the
   `CLAVIA_CLIENT_ID` of the dashboard's `.env.local` block, which is another client and gets `unauthorized_client`.
2. `make setup`: mkcert certificates, the `/etc/hosts` line (`127.0.0.2 app.acme.test api.acme.test`) and, on macOS, the
   loopback alias, with sudo. Clavia binds `127.0.0.1:443`, the demo `127.0.0.2:443`.
3. `make up install provision`: containers, dependencies, then Clavia configured for the demo; client ids and secrets
   land in `var/credentials.env`.
   It also makes four people to sign in as (password `acme-demo-password`): `alice@acme.test` (employee),
   `bob@acme.test` (manager), `carol@acme.test` (finance), `charlie@acme.test` (admin).
4. Put the API's id and secret in `.env` (`CLAVIA_API_CLIENT_ID`, `CLAVIA_API_CLIENT_SECRET`), run `make up` again, and
   fill the app's `.env.local` from the same file.
5. Grant the API's client its stake in the API, from the Clavia checkout (a grant is written from the shell only):
   `docker compose exec php bin/clavia clients:grant <CLAVIA_API_CLIENT_ID> --audience https://api.acme.test`.
   Without it Clavia answers every introspection `active: false` and the API refuses each token with a 401.

`make check` runs the checks in the container; the other targets are in the Makefile.

`composer check` runs PHPCS (PSR-12, 120 columns), Psalm level 1, deptrac and PHPUnit; CI runs it on PHP 8.5.

## Licence

BSD 3-Clause, see [LICENSE](LICENSE).
