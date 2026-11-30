# Clavia Acme demo: the API

The resource server of **Acme Expenses**, a demonstration of [Clavia](https://github.com/clavia-auth/clavia): sign in,
roles, and business decisions by OpenFGA, from a fresh Clavia install to sign-out. A PHP 8.5 API (Mezzio, hexagonal,
checked by deptrac) on [`clavia-auth/clavia-php`](https://github.com/clavia-auth/clavia-php). The front end is
[clavia-acme-demo-app](https://github.com/clavia-auth/clavia-acme-demo-app).

**Status: expense reports, decided by scope and role.** Today: protected resource metadata (RFC 9728), `GET /v1/me`,
expense reports (file, change, submit, approve, reject), and `acme:provision`, which defines this API, its roles, both
clients and the people at Clavia. OpenFGA decisions and step-up come next.

## The reports

A report belongs to one employee and moves one way: **draft** → **submitted** → **approved** or **rejected**. The
report itself decides what its state allows — a draft is nobody's to approve, a decided report is nobody's to decide
again — because that holds whoever is asking.

**Who** may do it is decided in two places, and it is worth watching both:

| Where | What it decides | Refusal |
|---|---|---|
| The route's guard, in the SDK | Whether the token carries the scope the operation needs | `403` with RFC 6750's `insufficient_scope` |
| `Application\Expenses\Visibility` | Whether this caller may touch this report | `404` for one they may not see, `403` for one that is not theirs |

In this slice the second answer comes from the scopes too: everyone sees their own, whoever holds `approve:expenses`
sees the queue, and nobody decides their own. It is deliberately crude — a manager here sees every department's —
and it is the whole of what the fine-grained slice replaces, with the same questions answered by OpenFGA from the
relationships between people and reports.

A report the caller may not see is reported **missing**, never forbidden: the API does not confirm that somebody
else's report exists.

| Where | What |
|---|---|
| [docs/configuration.md](docs/configuration.md) | How the API and the clients are defined at Clavia, field by field, and why |
| [docs/openapi/acme-api.yaml](docs/openapi/acme-api.yaml) | The API's contract; a test keeps it equal to the routes |
| `bin/acme acme:provision [--rotate-secrets]` | Creates or updates the API, roles and clients through the Management API |

## Run it locally (https)

1. A running Clavia (`make up install key migrate seed` in its checkout: it creates the `clavia-edge` network this
   stack joins). `cp .env.example .env`: it already holds the administrator machine client `make seed` registers
   (`clavia-dev-machine`, fixed since clavia-auth/clavia#293, so a `make reset` no longer invalidates it). Never the
   `CLAVIA_CLIENT_ID` of the dashboard's `.env.local` block, which is another client and gets `unauthorized_client`.
2. `make setup`: mkcert certificates, the `/etc/hosts` line (`127.0.0.2 app.acme.test api.acme.test`) and, on macOS, the
   loopback alias, with sudo. Clavia binds `127.0.0.1:443`, the demo `127.0.0.2:443`.
3. `make up install provision`: containers, dependencies, then Clavia configured for the demo — the API, its roles,
   its two clients, its people, and the API client's grant on the API. Nothing is copied by hand: the API's own
   credentials land in `var/api.env`, which this stack reads, and the application's in `var/app.env`.
   The people to sign in as, password `acme-demo-password`: `alice@acme.test` (employee), `bob@acme.test` (manager),
   `carol@acme.test` (finance), `charlie@acme.test` (admin).
4. Fill the application's `.env.local` from `var/app.env` (the Next.js repository's README).

Everything of step 3 runs again unchanged, so `make provision` is also how the demo is repaired after a
`make reset` in Clavia. A secret is handed out once, so `make provision ROTATE=1` is what fills `var/api.env` and
`var/app.env` for clients that already exist; the application's `.env.local` then takes the new secret.

`make check` runs the checks in the container; the other targets are in the Makefile.

`composer check` runs PHPCS (PSR-12, 120 columns), Psalm level 1, deptrac and PHPUnit; CI runs it on PHP 8.5.

## Licence

BSD 3-Clause, see [LICENSE](LICENSE).
