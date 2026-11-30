# Defining the API and the clients in Clavia

This is the configuration the demo needs at Clavia, the reason for each choice, and how to make it by hand or with the
`acme:provision` command (which does exactly this through the Management API, and can be run again: it creates what is
missing and updates what exists). The single source of the values is
`src/Application/Provisioning/AcmeBlueprint.php`.

Starting point: a fresh Clavia, with the Management API registered (`management-api:register`) and one administrator
(`roles:create`, `roles:assign`). Nothing else exists.

## 1. The resource server: the Acme Expenses API

A **resource server** is an API Clavia issues tokens for. Its **identifier** is the token's audience: `aud` is checked
before any scope, and a scope means nothing without one.

| Field | Value | Why |
|---|---|---|
| `identifier` | `https://api.acme.test` | The audience. A URL you control, never reused for another API. |
| `name` | `Acme Expenses API` | What people see on a consent screen. |
| `permissions` | `read:expenses`, `write:expenses`, `approve:expenses`, `export:expenses` | What a token for this API may hold. A permission belongs to the API and a client holds none of its own. |
| `enforce_policies` | `true` | Roles are enforced: a token carries only the permissions the person's roles give them on this API. With `false`, any signed-in person would get everything the client asks for. |
| `access_token_format` | `opaque` | The API introspects every token, so a logout or a revocation takes effect at once. A `jwt` token is valid until `exp` for an API that verifies it on its own. |

Management API: `POST /api/v1/resource-servers` (`create:resource_servers`), then `PATCH /api/v1/resource-servers/{id}` (`update:resource_servers`) to change it.

## 2. The roles

A person holds a permission **only through a role**. Roles are defined once and hold permissions on the API.

| Role | Permissions |
|---|---|
| `employee` | `read:expenses`, `write:expenses` |
| `manager` | `read:expenses`, `write:expenses`, `approve:expenses` |
| `finance` | `read:expenses`, `approve:expenses`, `export:expenses` |
| `admin` | all four |

Each permission is `{resource_server_id, value}`. Management API: `POST /api/v1/roles` (`create:roles`); a role is
given to a person with `PUT /api/v1/users/{id}/roles` (`update:roles`), and a role changes with `PATCH /api/v1/roles/{id}`. A role is not a business rule: whether a manager may approve
**this** report (their team's, below a limit) is the next slice, decided by OpenFGA, not by the token.

### The cast

`acme:provision` also makes four people, so the demo can be signed into at once. Each holds exactly the role listed
(`PUT /api/v1/users/{id}/roles`, run again at every provisioning), and they all share the public development password
`acme-demo-password` (`AcmeBlueprint::DEMO_PASSWORD`), set when the account is made and never changed afterwards.

| Person | Address | Role |
|---|---|---|
| Alice Martin | `alice@acme.test` | `employee` |
| Bob Durand | `bob@acme.test` | `manager` |
| Carol Bernard | `carol@acme.test` | `finance` |
| Charlie Petit | `charlie@acme.test` | `admin` |

Their addresses are verified, so they sign in at once. A role given by hand to one of them is taken away at the next run.

## 3. The web application client: Acme Expenses (the Next.js app)

A confidential client, because the Next.js server holds its secret: a backend for frontend. No token reaches a browser.

| Field | Value | Why |
|---|---|---|
| `client_type` | `confidential` | The secret never leaves the server. |
| `token_endpoint_auth_method` | `client_secret_basic` | One method per request, and it must equal the registered one. |
| `grant_types` | `authorization_code`, `refresh_token` | The sign-in, and the server-side refresh. Never the implicit flow, and PKCE (S256) is always on. |
| `redirect_uris` | `https://app.acme.test/auth/callback` | Matched **exactly**: no wildcard, no prefix. |
| `post_logout_redirect_uris` | `https://app.acme.test/` | Where RP-initiated logout may send the browser. |
| `backchannel_logout_uri` | `https://app.acme.test/auth/backchannel-logout` | Clavia posts a logout token here when a session ends elsewhere (an operator, a deactivation). `backchannel_logout_session_required` is on, so the `sid` is part of it. |
| `is_first_party` | `true` | Ours. Only a first-party client may ever be skipped at the consent screen; a third-party one never reaches a system API. |

The secret is shown **once**, in the answer to the creation. `acme:provision` writes it to `var/app.env` (mode 600,
one file per client so neither holds the other's secret) and never prints it; `--rotate-secrets` makes a new one.
Management API: `POST /api/v1/clients` (`create:clients`), `POST /api/v1/clients/{id}/rotate-secret`
(`update:clients`).

## 4. The machine client: Acme Expenses API

The API's own identity, a confidential client with the `client_credentials` grant. It introspects the opaque tokens it
receives (RFC 7662: a client authenticating with a secret, asking about a token for an API it has a stake in), and in
the authorization slice speaks for the API at the Authorization API (`/access/v1`). Its id and secret go to
`var/api.env` as `CLAVIA_API_CLIENT_ID` and `CLAVIA_API_CLIENT_SECRET`, which `compose.yaml` reads, so the API's
container has them the moment it is restarted.

A client's **grants** on an API are written from the shell only, never by an endpoint (otherwise a caller could widen
its own access), so this is the one piece of the demo's configuration that cannot go through the Management API.
**The API's client needs one**: Clavia answers an introspection call only about a token the caller has a stake in —
one it was issued, or one for an API it holds a grant on. The API's client was issued none of the tokens it receives,
so without a grant every answer is `active: false` and the API refuses each token with a 401.

`bin/grant-client` (part of `make provision`, and `make grant` on its own) runs
`bin/clavia clients:grant <the API's client> --audience https://api.acme.test` inside Clavia's own container, which it
finds on the `clavia-edge` network; `CLAVIA_CONTAINER` names it when that guess is wrong. Run it again after a
`make reset` in Clavia, which forgets the grant with everything else.

It also grants the client **`read:users` on the Management API**, and nothing else there. A report answers with each
person's id and their name at Clavia (`employee_id` and `employee_name`, `decided_by_id` and `decided_by_name`), so a
page shows "Alice Martin" rather than a UUID; the API reads it with `GET /api/v1/users/{id}` and remembers it five
minutes. It is the API's own client that asks, never the operator's machine client `acme:provision` runs as: the API
serving requests holds no authority to change Clavia. Without the grant, or without `CLAVIA_MANAGEMENT_URL`, the
names are null and the reports are shown by id — never refused.

## 5. Fine-grained authorization

Roles decide what a token may ask for. They cannot say *which* report a manager may approve, and that is what
this part is for: `acme:provision` switches fine-grained authorization on for the API
(`PUT /api/v1/resource-servers/{id}/authorization`, `update:resource_servers`), with the model from
`resources/authorization/acme.json` and the API's own machine client as the one that speaks for it.

| Written by | What | When |
|---|---|---|
| Clavia | `role:<id>#member@user:<id>` | Whenever somebody is given or loses a role |
| `acme:provision` | `company:acme#auditor` and `#approver`, by role; `team:<name>#member` and `#manager` | Every run, writing only what is missing |
| The API | `report:<id>#employee`, `#company`, `#owner_team` | As each report is filed |

The teams are written twice over, on purpose: into each account's `app_metadata`, from where Clavia works out the
API's `team` claim so the API never has to ask a directory who somebody is, and into the model, from where OpenFGA
works out whose reports a manager may decide.

Relationships are the API's own, written with its own client against the **Authorization API**, whose scopes a
grant from the shell gives it (`bin/grant-client`). Clavia keeps nothing of them: they live in OpenFGA alone.

`CLAVIA_ACCESS_URL` is where that API is, and is also its audience: `https://management.{domain}/access`, with no
trailing slash. `compose.yaml` sets it, so a stack started from a checkout that predates it has it missing — which
is what "CLAVIA_ACCESS_URL is not set" means. `make up` (which `make provision` now does first) brings the
container's settings up to date.

Two things are worth knowing about running this:

- **The first run cannot finish it.** It makes the API's own client, so only the next run has credentials to write
  relationships with. `make provision` therefore provisions, grants, restarts and provisions again.
- **A relationship written twice is refused**, so the run reads back what is on `company:acme` and each team, and
  writes the difference. A report's own relationships are written once, when it is filed.

On a Clavia that names no OpenFGA, switching it on answers `409`; the run records that, writes
`ACME_AUTHORIZATION=scopes`, and the API decides from the scopes alone.

### Where the XACML layers are

OpenFGA does not map one-to-one onto PAP, PIP, PDP and PEP. Two differences matter. OpenFGA never fetches
information itself: it knows only the relationships written beforehand and the context sent with each check. And
part of the policy lives in the data: `manager from owner_team` grants nothing until the relationships linking a
report to a team, and that team to its manager, are written. Writing a relationship can grant access.

| Layer | In OpenFGA | In this API |
|---|---|---|
| **PAP** (administration) | The authorization model: types, relations, conditions. Each version is immutable and has its own id. | `resources/authorization/acme.fga`, sent as `acme.json` by `acme:provision` (`AuthorizationBlueprint`). Clavia writes a new version only when the text differs. |
| **PIP** (information) | The relationships in the store, plus the context and contextual relationships sent with a check. | The three writers in the table above. At check time, the report's `amount` (`RelationshipReportAccess::toDecide`); the `large_amount` threshold is stored on the approver's relationship. |
| **PDP** (decision) | Check, BatchCheck, ListObjects, ListUsers. | The `Decisions` port: `allows()` is a Check, `resources()` is a ListObjects, both relayed by Clavia. |
| **PEP** (enforcement) | Not part of OpenFGA. | The route's scope guard, then `RelationshipReportAccess` per report. No answer is `NoDecision`, which the API refuses with `503` rather than deciding itself; `listFor` reads every id back from the API's own records rather than trusting the list. |

Clavia stands between the API and OpenFGA and carries part of the PAP and PIP work: it installs the model, keeps
role membership, and adds its own facts to a check's context. The API never talks to OpenFGA directly.

## 6. What the application asks for

`CLAVIA_SCOPES` in the app asks for `openid profile email offline_access` plus the four permissions (Clavia accepts `offline_access` since clavia-auth/clavia#292, on `main` and in the next release; the refresh token itself comes from the client's `refresh_token` grant), with
`CLAVIA_AUDIENCE=https://api.acme.test`. Clavia narrows the token to the API's permissions, then to what the person's
roles give: asking for more than you hold is not an error, you get less.

## 7. Order and verification

1. API → 2. roles → 3. clients (the secrets come last). Then, with a person who has a role:
   `GET https://api.acme.test/v1/me` with their token returns `kind: person` and exactly their role's scopes.
   Remove the role at Clavia and the next call returns fewer.
