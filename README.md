# Clavia Acme demo: the API

The resource server of **Acme Expenses**, a demonstration of [Clavia](https://github.com/clavia-auth/clavia): sign in,
roles, and business decisions by OpenFGA, from a fresh Clavia install to sign-out. A PHP 8.5 API (Mezzio, hexagonal,
checked by deptrac) on [`clavia-auth/clavia-php`](https://github.com/clavia-auth/clavia-php). The front end is
[clavia-acme-demo-app](https://github.com/clavia-auth/clavia-acme-demo-app).

**Status: expense reports, decided by relationships.** Today: protected resource metadata (RFC 9728), `GET /v1/me`,
expense reports (file, change, throw away a draft, submit, approve, reject), fine-grained authorization through
Clavia's Authorization API (AuthZEN over OpenFGA), and `acme:provision`, which defines this API, its roles, both
clients, the people, the model and the relationships at Clavia. Step-up and a third-party application come next.

## The reports

A report belongs to one employee and moves one way: **draft** → **submitted** → **approved** or **rejected**. The
report itself decides what its state allows — a draft is nobody's to approve, a decided report is nobody's to decide
again — because that holds whoever is asking.

**Who** may do it is decided in two places, and it is worth watching both:

| Where | What it decides | Refusal |
|---|---|---|
| The route's guard, in the SDK | Whether the token carries the scope the operation needs | `403` with RFC 6750's `insufficient_scope` |
| `Application\Expenses\ReportAccess` | Whether this caller may touch **this** report | `404` for one they may not see, `403` for one that is not theirs |

A report the caller may not see is reported **missing**, never forbidden: the API does not confirm that somebody
else's report exists.

Every refusal is logged with the reason the challenge carries (`invalid_token`, `insufficient_scope`, or none for
a refusal of this report rather than of this token), the method, the path and the status — never the token.
The caller is told no more than "no"; the deployment is told which "no" it was.

## Two ways to answer the second question

`ACME_AUTHORIZATION` chooses, and `acme:provision` writes it to `var/api.env` to match what it managed to set up.

- **`scopes`** (`Application\Expenses\ScopeReportAccess`): everybody sees their own, whoever holds
  `approve:expenses` sees the queue, nobody decides their own. Deliberately crude — a manager sees every
  department's — because a scope says what an application may ask for, never which report it may ask about.
- **`relationships`** (`Adapter\Secondary\Authorization\RelationshipReportAccess`): the same four questions, asked
  of Clavia's Authorization API (AuthZEN 1.0) and answered by OpenFGA from the relationships this API wrote. The
  model is `resources/authorization/acme.fga`; `viewer`, `writer` and `decider` are relations of it.

What the model says, and the scopes cannot:

| Who | May decide |
|---|---|
| A manager | Their own team's reports, at any amount — never their own |
| Finance | Any team's, from €500 up (a condition the relationship and the request each carry half of) |
| An administrator | Any team's, at any amount |

The demo's cast makes the difference visible: Bob manages the `field` team, so he decides Alice's reports and not
Dave's, who is in `back-office`. Clavia adds what it knows of the subject to every question
(`context.clavia.subject`), writes `role:<id>#member` itself from its own roles, and refuses a question about a
type the model does not declare.

**No answer is never a yes.** Clavia unreachable, OpenFGA too slow or a question it refuses are all one
`NoDecision`, which the API answers `503` with — never a decision of its own, and never a fall back on the scopes.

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
